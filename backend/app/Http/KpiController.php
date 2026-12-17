<?php

namespace App\Http;

use App\Domain\{Access, FundingKpi, KpiInputs, TeamKpi};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class KpiController
{
    public function settings(Request $request, TeamKpi $kpi): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'team_id' => 'required|integer|exists:teams,id',
            'month' => 'required|date_format:Y-m',
            'enabled' => 'required|boolean',
            'preset' => 'nullable|in:funding,pdm,credit,previous',
        ]);

        DB::transaction(function () use ($request, $kpi, $data) {
            $team = (int) $data['team_id'];
            $teamRecord = DB::table('teams')->where('id', $team)->lockForUpdate()->first();
            $preset = $data['preset'] ?? null;
            $requiredTeam = match ($preset) {'pdm' => 'pdm', 'credit' => 'kredit', default => null};
            if ($requiredTeam && mb_strtolower(trim($teamRecord->name)) !== $requiredTeam) {
                throw ValidationException::withMessages(['preset' => 'Pilih paket sesuai tim.']);
            }
            $key = ['team_id' => $team, 'month' => $data['month'].'-01'];
            DB::table('kpi_periods')->updateOrInsert($key, ['enabled' => (bool) $data['enabled']]);
            $period = $kpi->period($team, $data['month']);

            if ($preset === 'previous') {
                $this->copyPrevious($kpi, $period);
            }
            if (in_array($preset, ['funding', 'pdm'], true)) {
                $type = FundingKpi::activity($team, $request->user()->id);
                foreach (FundingKpi::PRODUCTS as $product) {
                    $identity = ['period_id' => $period->id, 'label' => $product];
                    $metricKey = DB::table('kpi_metrics')->where($identity)->value('metric_key') ?? Access::id();
                    DB::table('kpi_metrics')->updateOrInsert(
                        $identity,
                        ['metric_key' => $metricKey, 'activity_type_id' => $type, 'method' => 'funding', 'unit' => 'Rp', 'choice_value' => $product,
                            'choice_key' => 'produk', 'number_key' => 'nominal_dana', 'enabled' => true],
                    );
                }
            }

            if ($preset === 'pdm') {
                $this->importMetric($period, 'Nasabah baru', 'nasabah', 'customers');
            }
            if ($preset === 'credit') {
                $this->importMetric($period, 'Pencairan kredit', 'Rp', 'disbursement');
                $this->importMetric($period, 'Kredit cair', 'transaksi', 'loan_count');
                $this->creditActivities($period);
            }

            Access::audit($request->user(), 'Pengaturan KPI tim', $period->id);
        }, 3);

        return $this->backToSettings((int) $data['team_id'], $data['month'], 'Pengaturan KPI disimpan.');
    }

    private function importMetric(object $period, string $label, string $unit, string $method): void
    {
        $metrics = DB::table('kpi_metrics')->where('period_id', $period->id);
        if ((clone $metrics)->where('method', $method)->exists()) {
            (clone $metrics)->where('method', $method)->update(['enabled' => true]);
            return;
        }
        $name = $label;
        for ($suffix = 1; (clone $metrics)->where('label', $name)->exists(); $suffix++) {
            $name = $label.' (impor '.$suffix.')';
        }
        DB::table('kpi_metrics')->insert([
            'period_id' => $period->id, 'metric_key' => Access::id(), 'activity_type_id' => null, 'label' => $name, 'unit' => $unit, 'method' => $method,
        ]);
    }

    private function creditActivities(object $period): void
    {
        $type = DB::table('activity_types')->where(['team_id' => $period->team_id, 'label' => 'Kegiatan kredit'])->whereNull('archived_at')->first();
        $schema = $type ? DB::table('forms')->where(['type_id' => $type->id, 'state' => 'published'])
            ->orderByDesc('version')->value('fields') : null;
        $fields = $schema ? array_column(json_decode($schema, true, flags: JSON_THROW_ON_ERROR), null, 'key') : [];
        if (($fields['jenis']['type'] ?? null) !== 'choice' || !in_array('Survei', $fields['jenis']['options'], true)) {
            return;
        }
        $rules = [['Laporan survei', 'laporan', 'count', null]];
        if (($fields['debitur']['type'] ?? null) === 'number') {
            $rules[] = ['Debitur disurvei', 'debitur', 'sum', 'debitur'];
        }
        foreach ($rules as [$label, $unit, $method, $number]) {
            $key = ['period_id' => $period->id, 'label' => $label];
            if (!DB::table('kpi_metrics')->where($key)->exists()) {
                DB::table('kpi_metrics')->insert($key + [
                    'metric_key' => Access::id(), 'activity_type_id' => $type->id, 'unit' => $unit, 'method' => $method,
                    'number_key' => $number, 'choice_key' => 'jenis', 'choice_value' => 'Survei',
                ]);
            }
        }
    }

    private function copyPrevious(TeamKpi $kpi, object $period): void
    {
        if ($kpi->metrics($period->id)->exists()) {
            throw ValidationException::withMessages(['preset' => 'Penyalinan tersedia pada periode yang belum memiliki indikator.']);
        }

        $last = DB::table('kpi_periods as p')->where('p.team_id', $period->team_id)->where('p.month', '<', $period->month)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('kpi_metrics as m')->whereColumn('m.period_id', 'p.id'))
            ->orderByDesc('p.month')->value('p.id');
        if (!$last) {
            throw ValidationException::withMessages(['preset' => 'Belum ada periode sebelumnya yang memiliki indikator.']);
        }
        foreach ($kpi->metrics($last)->orderBy('id')->get() as $metric) {
            $row = (array) $metric;
            unset($row['id']);
            $row['period_id'] = $period->id;
            DB::table('kpi_metrics')->insert($row);
        }
    }

    public function createMetric(Request $request, TeamKpi $kpi, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'label' => 'required|string|max:80',
            'unit' => 'required|string|max:24',
            'activity_type_id' => 'required|ulid',
            'method' => 'required|in:count,sum',
            'number_key' => 'nullable|required_if:method,sum|string|max:40',
            'choice' => 'nullable|string|max:141',
        ]);
        if (in_array(mb_strtolower($data['label']), ['tabungan', 'deposito', 'total dpk'], true)) {
            throw ValidationException::withMessages(['label' => 'Nama ini digunakan oleh paket Funding.']);
        }

        $period = DB::transaction(function () use ($request, $kpi, $id, $data) {
            $period = DB::table('kpi_periods')->where('id', $id)->lockForUpdate()->first();
            abort_unless($period, 404);
            $form = DB::table('forms as f')->join('activity_types as t', 't.id', '=', 'f.type_id')
                ->where(['t.id' => $data['activity_type_id'], 't.team_id' => $period->team_id, 'f.state' => 'published'])
                ->whereNull('t.archived_at')
                ->orderByDesc('f.version')->lockForUpdate()->first(['f.fields']);
            abort_unless($form, 404);
            $fields = array_column(json_decode($form->fields, true), null, 'key');
            $key = $data['method'] === 'sum' ? $data['number_key'] : null;
            if ($key && ($fields[$key]['type'] ?? null) !== 'number') {
                throw ValidationException::withMessages(['number_key' => 'Pilih kolom angka dari formulir ini.']);
            }
            [$choiceKey, $choiceValue] = explode(':', $data['choice'] ?? '', 2) + [null, null];
            if ($choiceKey && (($fields[$choiceKey]['type'] ?? null) !== 'choice'
                || !in_array($choiceValue, $fields[$choiceKey]['options'], true))) {
                throw ValidationException::withMessages(['choice' => 'Pilih opsi yang masih tersedia pada formulir ini.']);
            }
            if ($kpi->metrics($period->id)->where('label', $data['label'])->exists()) {
                throw ValidationException::withMessages(['label' => 'Nama indikator sudah dipakai pada periode ini.']);
            }
            $metric = DB::table('kpi_metrics')->insertGetId([
                'period_id' => $period->id, 'metric_key' => Access::id(), 'activity_type_id' => $data['activity_type_id'],
                'label' => $data['label'], 'unit' => $data['unit'], 'method' => $data['method'],
                'number_key' => $key, 'choice_key' => $choiceKey ?: null, 'choice_value' => $choiceValue,
            ]);
            Access::audit($request->user(), 'Tambah indikator KPI', $metric);
            return $period;
        }, 3);

        return $this->backToSettings($period->team_id, substr($period->month, 0, 7), 'Indikator KPI ditambahkan.');
    }

    public function metricState(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate(['enabled' => 'required|boolean']);
        $metric = $this->metric($id);
        DB::table('kpi_metrics')->where('id', $id)->update(['enabled' => (bool) $data['enabled']]);
        Access::audit($request->user(), 'Ubah status indikator KPI', $id);

        return $this->backToSettings($metric->team_id, substr($metric->month, 0, 7), 'Status indikator diperbarui.');
    }

    public function targets(Request $request, TeamKpi $kpi, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $metric = $this->metric($id);
        $month = substr($metric->month, 0, 7);
        $data = $request->validate([
            'targets' => 'required|array',
            'targets.*' => ['nullable', TeamKpi::integerTarget($metric) ? 'integer' : 'decimal:0,2', 'min:0', 'max:999999999999999'],
        ]);
        $people = $kpi->roster($metric->team_id, $month)->pluck('id');
        foreach (array_keys($data['targets']) as $person) {
            if (!ctype_digit((string) $person) || !$people->containsStrict((int) $person)) {
                throw ValidationException::withMessages(['targets' => 'Petugas harus ditugaskan pada tim selama periode target.']);
            }
        }

        DB::transaction(function () use ($request, $id, $data) {
            DB::table('kpi_metrics')->where('id', $id)->lockForUpdate()->first();
            foreach ($data['targets'] as $userId => $value) {
                $key = ['metric_id' => $id, 'user_id' => $userId];
                if ($value === null) {
                    DB::table('kpi_targets')->where($key)->delete();
                } else {
                    DB::table('kpi_targets')->updateOrInsert($key, ['amount' => $value]);
                }
            }
            Access::audit($request->user(), 'Simpan target KPI', $id);
        }, 3);

        return $this->backToSettings($metric->team_id, $month, 'Target disimpan.');
    }

    public function import(Request $request, TeamKpi $kpi, KpiInputs $inputs, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(KpiInputs::KINDS))],
            'source' => 'required|file|extensions:xlsx,csv|max:2048',
        ]);
        $period = DB::table('kpi_periods')->where('id', $id)->first();
        abort_unless($period, 404);
        $required = $data['kind'] === 'customer' ? 'customers' : 'disbursement';
        abort_unless($kpi->metrics($id)->where('method', $required)->exists(), 422, 'Aktifkan paket KPI yang sesuai pada periode ini.');
        $result = $inputs->import($request->user(), $period, $data['kind'], $request->file('source'));
        $message = 'Impor selesai. '.$result['saved'].' baris baru, '.$result['updated'].' saldo diperbarui, '
            .$result['repeated'].' baris sudah tercatat.';
        return $this->backToSettings($period->team_id, substr($period->month, 0, 7), $message);
    }

    public function template(string $kind): StreamedResponse
    {
        Gate::authorize('manage-catalog');
        $format = KpiInputs::KINDS[$kind] ?? null;
        abort_unless($format, 404);
        return response()->streamDownload(static function () use ($format) {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, $format['header'], ',', '"', '');
            fclose($stream);
        }, 'format-kpi-'.$kind.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function metric(int $id): object
    {
        $metric = DB::table('kpi_metrics as m')->join('kpi_periods as p', 'm.period_id', '=', 'p.id')
            ->where('m.id', $id)->first(['m.*', 'p.team_id', 'p.month']);
        abort_unless($metric, 404);

        return $metric;
    }

    private function backToSettings(int $team, string $month, string $notice): RedirectResponse
    {
        return redirect('/panel/ringkasan?'.http_build_query(['tab' => 'pengaturan-kpi', 'team_id' => $team, 'month' => $month]))
            ->with('notice', $notice);
    }
}
