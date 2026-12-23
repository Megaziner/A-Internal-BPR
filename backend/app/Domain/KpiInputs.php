<?php

namespace App\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

final class KpiInputs
{
    public const KINDS = [
        'customer' => ['label' => 'Nasabah baru', 'header' => ['tanggal', 'username_petugas', 'referensi']],
        'loan' => ['label' => 'Pencairan kredit', 'header' => ['tanggal', 'username_petugas', 'referensi', 'nominal']],
        'balance' => ['label' => 'Baki debet', 'header' => ['tanggal', 'username_petugas', 'nominal']],
    ];

    public const METHODS = ['customers' => 'customer', 'disbursement' => 'loan', 'loan_count' => 'loan', 'balance' => 'balance'];

    private const MAX_ROWS = 2500;

    public function import(User $actor, object $period, string $kind, UploadedFile $file): array
    {
        $header = self::KINDS[$kind]['header'];
        $rows = $this->read($file);
        $head = array_shift($rows) ?? [];
        $head = array_map(fn ($value) => strtolower(trim((string) $value, "\xEF\xBB\xBF \t\r\n")), $head);
        if (array_slice($head, 0, count($header)) !== $header || array_filter(array_slice($head, count($header)))) {
            $this->invalid('Header harus '.implode(', ', $header).'.');
        }

        return DB::transaction(function () use ($actor, $period, $kind, $header, $rows) {
            DB::table('teams')->where('id', $period->team_id)->lockForUpdate()->first();
            $month = substr($period->month, 0, 7);
            $lastDay = CarbonImmutable::parse($period->month, 'Asia/Makassar')->endOfMonth()->toDateString();
            $people = DB::table('assignments as a')->join('users as u', 'u.id', '=', 'a.user_id')
                ->where('a.team_id', $period->team_id)
                ->whereIn('a.assignment_role', TeamKpi::PARTICIPANT_ROLES)
                ->where('a.starts_on', '<=', $lastDay)
                ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $month.'-01'))
                ->get(['u.id', 'u.username', 'a.starts_on', 'a.ends_on'])
                ->groupBy(fn ($assignment) => mb_strtolower($assignment->username));

            $entries = [];
            foreach ($rows as $offset => $cells) {
                if (!array_filter($cells, fn ($v) => $v !== null && trim((string) $v) !== '')) {
                    continue;
                }
                $line = $offset + 2;
                if ($offset >= self::MAX_ROWS || array_filter(array_slice($cells, count($header)), fn ($v) => filled($v))) {
                    $this->invalid('Baris '.$line.' melebihi batas atau memiliki kolom tambahan.');
                }
                $data = array_combine($header, array_slice(array_pad($cells, count($header), null), 0, count($header)));
                $day = $this->day($data['tanggal']);
                if (!$day || !str_starts_with($day, $month.'-') || $day > Access::today()) {
                    $this->invalid('Baris '.$line.' perlu tanggal yang valid pada bulan KPI dan tidak melewati hari ini (WITA).');
                }
                $username = mb_strtolower(trim((string) $data['username_petugas']));
                $person = $people->get($username)?->first(
                    fn ($assignment) => $assignment->starts_on <= $day && (!$assignment->ends_on || $assignment->ends_on >= $day)
                );
                if (!$person) {
                    $this->invalid('Baris '.$line.' perlu username petugas yang ditugaskan pada tim tersebut pada tanggal data.');
                }
                $reference = $kind === 'balance' ? null : trim((string) ($data['referensi'] ?? ''));
                if ($reference !== null && ($reference === '' || mb_strlen($reference) > 100 || preg_match('/[\x00-\x1f\x7f]/u', $reference))) {
                    $this->invalid('Baris '.$line.' perlu referensi yang valid, maksimal 100 karakter.');
                }
                $amount = null;
                if (array_key_exists('nominal', $data)) {
                    $value = $data['nominal'];
                    $number = is_float($value) && $value === floor($value) ? sprintf('%.0F', $value) : trim((string) $value);
                    if (!preg_match('/^\d{1,15}$/D', $number) || ($kind === 'loan' && (int) $number < 1)) {
                        $this->invalid('Baris '.$line.' perlu nominal rupiah penuh'.($kind === 'loan' ? ' lebih dari nol' : ' minimal nol').'.');
                    }
                    $amount = (int) $number;
                }
                $hash = hash('sha256', $reference === null ? $day.'/'.$person->id : mb_strtolower($reference));
                $entry = ['work_date' => $day, 'user_id' => (int) $person->id, 'reference' => $reference, 'amount' => $amount];
                if (isset($entries[$hash]) && !$this->same($entries[$hash]['entry'], $entry)) {
                    $this->invalid('Baris '.$line.' menggunakan referensi atau posisi saldo yang sama dengan isi berbeda.');
                }
                $entries[$hash] = ['entry' => $entry, 'line' => $line];
            }
            if (!$entries) {
                $this->invalid('File belum berisi data untuk diimpor.');
            }

            $saved = 0;
            $repeated = 0;
            $updated = 0;
            foreach (array_chunk($entries, 250, true) as $batch) {
                $existing = $this->query($period->team_id, $kind)
                    ->whereIn('reference_hash', array_keys($batch))->get()->keyBy('reference_hash');
                $inserts = [];
                foreach ($batch as $hash => ['entry' => $entry, 'line' => $line]) {
                    $prior = $existing->get($hash);
                    if (!$prior) {
                        $inserts[] = $entry + ['team_id' => $period->team_id, 'kind' => $kind, 'reference_hash' => $hash];
                    } elseif ($this->same((array) $prior, $entry)) {
                        $repeated++;
                    } elseif ($kind === 'balance') {
                        DB::table('kpi_source_rows')->where('id', $prior->id)->update(['amount' => $entry['amount']]);
                        $updated++;
                    } else {
                        $this->invalid('Baris '.$line.' berbeda dengan data yang sudah tersimpan untuk referensi tersebut.');
                    }
                }
                if ($inserts) {
                    DB::table('kpi_source_rows')->insert($inserts);
                    $saved += count($inserts);
                }
            }
            Access::audit($actor, 'Impor KPI '.self::KINDS[$kind]['label'], $period->team_id.'/'.$month);

            return compact('saved', 'repeated', 'updated');
        }, 3);
    }

    public function query(int $team, string $kind): Builder
    {
        return DB::table('kpi_source_rows')->where(['team_id' => $team, 'kind' => $kind]);
    }

    public function totals(int $team, string $from, string $to, Collection $officers): Collection
    {
        return DB::table('kpi_source_rows')->where('team_id', $team)->whereIn('user_id', $officers)
            ->whereIn('kind', ['loan', 'customer'])->whereBetween('work_date', [$from, $to])
            ->groupBy('kind', 'user_id')->selectRaw('kind, user_id, COUNT(*) AS quantity, SUM(amount) AS nominal')
            ->get()->groupBy('kind')->map(fn ($group) => $group->keyBy('user_id'));
    }

    public function balance(int $team, string $from, string $to, Collection $officers): array
    {
        $query = $this->query($team, 'balance')->whereBetween('work_date', [$from, $to]);
        $date = (clone $query)->max('work_date');
        $amounts = $date === null ? [] : $query->where('work_date', $date)
            ->whereIn('user_id', $officers)->pluck('amount', 'user_id')->map(fn ($amount) => (int) $amount)->all();

        return ['date' => $date, 'amounts' => $amounts];
    }

    private function same(array $prior, array $entry): bool
    {
        return $prior['work_date'] === $entry['work_date'] && (int) $prior['user_id'] === $entry['user_id']
            && ($prior['amount'] === null ? null : (int) $prior['amount']) === $entry['amount'];
    }

    private function day($value): ?string
    {
        if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 100000) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        $value = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }
        return null;
    }

    private function read(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (strtolower($file->getClientOriginalExtension()) === 'csv') {
            $handle = fopen($path, 'rb');
            if (!$handle) {
                $this->invalid('File CSV tidak dapat dibaca.');
            }
            try {
                $first = fgets($handle);
                if ($first === false || !mb_check_encoding($first, 'UTF-8')) {
                    $this->invalid('Simpan file CSV dalam format UTF-8.');
                }
                $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
                rewind($handle);
                $rows = [];
                while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                    if (!mb_check_encoding(implode('', $row), 'UTF-8')) {
                        $this->invalid('Simpan file CSV dalam format UTF-8.');
                    }
                    $rows[] = $row;
                    if (count($rows) > self::MAX_ROWS + 1) {
                        $this->invalid('Gunakan paling banyak '.self::MAX_ROWS.' baris data per file.');
                    }
                }
                return $rows;
            } finally {
                fclose($handle);
            }
        }

        try {
            $reader = new Xlsx();
            $reader->setReadDataOnly(true);
            $sheetName = $reader->listWorksheetNames($path)[0] ?? null;
            if (!$sheetName) {
                $this->invalid('File Excel tidak berisi sheet.');
            }
            $reader->setLoadSheetsOnly($sheetName);
            $reader->setReadFilter(new class implements IReadFilter {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return in_array($columnAddress, ['A', 'B', 'C', 'D', 'E'], true);
                }
            });
            $book = $reader->load($path);
            try {
                $sheet = $book->getSheet(0);
                if ($sheet->getHighestDataRow() > self::MAX_ROWS + 1) {
                    $this->invalid('Gunakan paling banyak '.self::MAX_ROWS.' baris data per file.');
                }
                foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
                    if ($sheet->getCell($coordinate)->getDataType() === DataType::TYPE_FORMULA) {
                        $this->invalid('Tempel nilai sumber sebagai Values sebelum mengimpor.');
                    }
                }
                return $sheet->rangeToArray('A1:E'.$sheet->getHighestDataRow(), null, false, false);
            } finally {
                $book->disconnectWorksheets();
            }
        } catch (\PhpOffice\PhpSpreadsheet\Exception $error) {
            $this->invalid('File XLSX tidak dapat dibaca. Gunakan lembar pertama dengan format impor.');
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['source' => $message]);
    }
}
