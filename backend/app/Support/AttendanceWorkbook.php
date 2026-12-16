<?php
namespace App\Support;

use App\Domain\AttendanceMatrix;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\{Coordinate,DataType};
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\{Alignment,Border,Fill};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class AttendanceWorkbook
{
    public function make(array $report, array $filter): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getProperties()->setTitle('Rekap Istirahat');
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $period = $filter['from'].' s.d. '.$filter['to'].' | WITA | '.($filter['weekdays'] ? 'Senin–Jumat' : 'Semua tanggal');
        if (!empty($filter['break_status'])) {
            $period .= ' | '.AttendanceMatrix::STATUSES[$filter['break_status']];
        }
        $this->matrix($book->getActiveSheet(),$report,$period);
        $this->detail($book->createSheet(),$report,$period);
        $book->setActiveSheetIndex(0);
        return $book;
    }

    private function title(Worksheet $ws, string $title, string $period, string $last): void
    {
        $ws->mergeCells('A1:'.$last.'1')->setCellValue('A1',strtoupper($title));
        $ws->mergeCells('A2:'.$last.'2')->setCellValue('A2',$period);
        $ws->getStyle('A1:'.$last.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('112D50');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('FFFFFF');
        $ws->getStyle('A2')->getFont()->getColor()->setRGB('3D5977');
        $ws->getRowDimension(1)->setRowHeight(26);
        $ws->getRowDimension(2)->setRowHeight(21);
        $ws->setShowGridlines(false);
    }

    private function style(Worksheet $ws, string $last, int $bottom): void
    {
        $ws->getStyle('A3:'.$last.$bottom)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CFDDEA');
        $ws->getStyle('A3:'.$last.'4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DAEAF9');
        $ws->getStyle('A3:'.$last.'4')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $ws->getStyle('A3:'.$last.'4')->getFont()->setBold(true);
        $ws->getRowDimension(4)->setRowHeight(28);
    }

    private function matrix(Worksheet $ws, array $r, string $period): void
    {
        $name = 'Rekap Istirahat';
        $ws->setTitle($name);
        $last = Coordinate::stringFromColumnIndex(6 * max(1, count($r['days'])));
        $this->title($ws, $name, $period, $last);
        $ws->freezePane('A5');

        if ($r['days'] === []) {
            $ws->mergeCells('A3:F3')->setCellValue('A3', 'Tidak ada tanggal sesuai filter.');
            $ws->getColumnDimension('A')->setWidth(26);
            return;
        }

        $byDay = [];
        foreach ($r['breaks'] as $session) {
            $byDay[$session['date']][] = $session;
        }

        $this->style($ws, $last, 4);
        $ws->getRowDimension(3)->setRowHeight(23);
        $ws->getRowDimension(4)->setRowHeight(21);
        $ws->getStyle('A3:'.$last.'4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ($r['days'] as $i => $day) {
            $columns = [];
            foreach ([26, 13, 12, 12, 12, 21] as $offset => $width) {
                $column = Coordinate::stringFromColumnIndex($i * 6 + $offset + 1);
                $ws->getColumnDimension($column)->setWidth($width);
                $columns[] = $column;
            }
            [$officer, $team, $start, $end, $duration, $status] = $columns;
            foreach ([$officer => 'Petugas', $team => 'Tim', $status => 'Status'] as $column => $label) {
                $ws->mergeCells($column.'3:'.$column.'4')->setCellValue($column.'3', $label);
            }
            $dateHeader = $start.'3:'.$duration.'3';
            $ws->mergeCells($dateHeader)->setCellValue($start.'3', Date::PHPToExcel(new DateTimeImmutable($day.'T00:00:00Z')));
            $ws->getStyle($start.'3')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $ws->getStyle($dateHeader)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DDF1EB');
            $ws->fromArray(['Mulai', 'Selesai', 'Durasi'], null, $start.'4');

            $sessions = $byDay[$day] ?? [];
            $bottom = 4 + count($sessions);
            if ($sessions !== []) {
                $ws->getStyle($officer.'5:'.$status.$bottom)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CFDDEA');
            }
            $ws->getStyle($status.'3:'.$status.$bottom)->getBorders()->getRight()
                ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('A4BED4');

            foreach ($sessions as $j => $row) {
                $n = $j + 5;
                $this->string($ws, $officer.$n, $row['name']);
                $this->string($ws, $team.$n, $row['team']);
                $this->clock($ws, $start.$n, $row['start'], 'hh:mm:ss');
                if ($row['end'] !== null) {
                    $this->clock($ws, $end.$n, $row['end'], 'hh:mm:ss');
                    $this->fraction($ws, $duration.$n, $row['seconds'], '[h]:mm:ss');
                }
                $this->string($ws, $status.$n, $row['status']);
                $color = match ($row['status']) {
                    AttendanceMatrix::STATUSES['active'] => 'FFF0C7',
                    AttendanceMatrix::STATUSES['unfinished'] => 'FBE3E4',
                    default => 'DDF1EB',
                };
                $ws->getStyle($status.$n)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
            }
        }
    }

    private function detail(Worksheet $ws, array $r, string $period): void
    {
        $name = 'Detail Istirahat';
        $ws->setTitle($name);
        $keys = ['date','name','team','number','start','end','seconds','status'];
        $titles = ['Tanggal','Nama petugas','Tim','Sesi ke','Mulai','Selesai','Durasi','Status'];
        $last = Coordinate::stringFromColumnIndex(count($keys));
        $rows = $r['breaks'];
        $this->title($ws,$name,$period,$last);
        $ws->fromArray($titles,null,'A4');
        $this->style($ws,$last,max(4,4+count($rows)));
        foreach ($rows as $i=>$row) {
            $n = $i+5;
            foreach ($keys as $j=>$key) {
                $coord = Coordinate::stringFromColumnIndex($j+1).$n;
                $value = $row[$key] ?? null;
                if ($key==='date') {
                    $ws->setCellValue($coord,Date::PHPToExcel(new DateTimeImmutable($value.'T00:00:00Z')));
                    $ws->getStyle($coord)->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
                } elseif (in_array($key,['start','end'],true) && $value !== null) $this->clock($ws,$coord,$value);
                elseif ($key==='seconds' && $value !== null) $this->fraction($ws,$coord,(int)$value);
                elseif ($key==='number') $ws->setCellValue($coord,$value);
                elseif ($value !== null) $this->string($ws,$coord,(string)$value);
            }
        }
        foreach ($keys as $j=>$key) $ws->getColumnDimension(Coordinate::stringFromColumnIndex($j+1))->setWidth($key==='name'?26:16);
        $ws->setAutoFilter('A4:'.$last.max(4,4+count($rows)));
        $ws->freezePane('D5');
    }

    private function string(Worksheet $ws,string $cell,string $text): void
    {
        $ws->setCellValueExplicit($cell,$text,DataType::TYPE_STRING);
    }

    private function fraction(Worksheet $ws,string $cell,int $seconds,string $format = '[h]:mm'): void
    {
        $ws->setCellValue($cell,$seconds/86400);
        $ws->getStyle($cell)->getNumberFormat()->setFormatCode($format);
    }

    private function clock(Worksheet $ws,string $cell,string $time,string $format = 'hh:mm'): void
    {
        [$h,$m,$s] = array_map('intval',explode(':',$time));
        $ws->setCellValue($cell,($h*3600+$m*60+$s)/86400);
        $ws->getStyle($cell)->getNumberFormat()->setFormatCode($format);
    }
}
