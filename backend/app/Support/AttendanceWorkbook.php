<?php

namespace App\Support;

use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use RuntimeException;
use Throwable;
use ZipArchive;

final class AttendanceWorkbook
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public function make(array $report, array $filter, string $filterLabel): string
    {
        $file = tempnam(sys_get_temp_dir(), 'bpr-istirahat-');
        if ($file === false) {
            throw new RuntimeException('Berkas rekap tidak dapat dibuat.');
        }
        $zip = new ZipArchive();
        try {
            if (!copy(resource_path('templates/rekap-istirahat.xlsx'), $file) || $zip->open($file) !== true) {
                throw new RuntimeException('Template rekap tidak tersedia.');
            }

            $period = [
                'C5' => $this->date($filter['from']),
                'E5' => $this->date($filter['to']),
                'C6' => $filterLabel,
            ];
            $recap = array_map(fn ($group) => [
                $this->date($group['date']), $group['name'], $group['team'], count($group['sessions']),
                $group['finished'], $group['running'], $group['seconds'] / 86400,
            ], $report['groups']);
            $details = array_map(fn ($session) => [
                $this->date($session['date']), $session['name'], $session['team'], $session['number'],
                $this->clock($session['start']), $this->clock($session['end']),
                $session['seconds'] === null ? null : $session['seconds'] / 86400, $session['status'],
            ], $report['breaks']);
            $totals = $report['totals'];

            $this->sheet($zip, 1, 'H', $recap, $period + [
                'B9' => $totals['count'], 'D9' => $totals['finished'], 'F9' => $totals['running'],
                'H9' => $totals['seconds'] / 86400,
            ]);
            $this->sheet($zip, 2, 'I', $details, $period + [
                'B8' => 'Data rekap istirahat BPR Kotabaru sesuai periode dan filter.',
            ]);

            if (!$zip->close()) {
                throw new RuntimeException('Rekap Excel gagal disimpan.');
            }
            return $file;
        } catch (Throwable $error) {
            unset($zip);
            unlink($file);
            throw $error;
        }
    }

    private function sheet(ZipArchive $zip, int $index, string $last, array $records, array $labels): void
    {
        $sheetPath = 'xl/worksheets/sheet'.$index.'.xml';
        $tablePath = 'xl/tables/table'.$index.'.xml';
        $sheet = $this->xml($zip, $sheetPath);
        $xpath = new DOMXPath($sheet);
        $xpath->registerNamespace('x', self::NS);
        foreach ($labels as $address => $value) {
            $cell = $xpath->query('//x:sheetData/x:row/x:c[@r="'.$address.'"]')->item(0);
            $this->value($cell, $value);
        }

        $body = $xpath->query('//x:sheetData')->item(0);
        $first = $xpath->query('x:row[@r="12"]', $body)->item(0);
        $next = $xpath->query('x:row[@r="13"]', $body)->item(0);
        foreach (iterator_to_array($xpath->query('x:row[@r >= 12]', $body)) as $row) {
            $body->removeChild($row);
        }

        $width = ord($last) - ord('B') + 1;
        foreach (array_values($records ?: [array_fill(0, $width, null)]) as $offset => $values) {
            $row = ($offset === 0 ? $first : $next)->cloneNode(true);
            $number = $offset + 12;
            $row->setAttribute('r', (string) $number);
            foreach ($xpath->query('x:c', $row) as $cell) {
                $column = $cell->getAttribute('r')[0];
                $cell->setAttribute('r', $column.$number);
                $this->value($cell, $values[ord($column) - ord('B')] ?? null);
            }
            $body->appendChild($row);
        }

        $end = 11 + max(1, count($records));
        $conditionColumn = $index === 1 ? 'G' : 'I';
        foreach ($sheet->getElementsByTagNameNS(self::NS, 'conditionalFormatting') as $format) {
            $format->setAttribute('sqref', $conditionColumn.'12:'.$conditionColumn.$end);
        }
        foreach ($sheet->getElementsByTagNameNS(self::NS, 'dimension') as $dimension) {
            $dimension->setAttribute('ref', 'A1:'.$last.$end);
        }
        $table = $this->xml($zip, $tablePath);
        $range = 'B11:'.$last.$end;
        $table->documentElement->setAttribute('ref', $range);
        $table->getElementsByTagNameNS(self::NS, 'autoFilter')->item(0)->setAttribute('ref', $range);

        if (!$zip->addFromString($sheetPath, $sheet->saveXML()) || !$zip->addFromString($tablePath, $table->saveXML())) {
            throw new RuntimeException('Isi rekap Excel gagal ditulis.');
        }
    }

    private function xml(ZipArchive $zip, string $part): DOMDocument
    {
        $xml = $zip->getFromName($part);
        $document = new DOMDocument();
        if ($xml === false || !$document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Struktur template rekap tidak valid.');
        }
        return $document;
    }

    private function value(DOMElement $cell, int|float|string|null $value): void
    {
        $cell->replaceChildren();
        $cell->removeAttribute('t');
        if ($value === null) {
            return;
        }
        $document = $cell->ownerDocument;
        if (is_string($value)) {
            $cell->setAttribute('t', 'inlineStr');
            $inline = $document->createElementNS(self::NS, 'x:is');
            $text = $document->createElementNS(self::NS, 'x:t');
            $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            $text->appendChild($document->createTextNode($value));
            $inline->appendChild($text);
            $cell->appendChild($inline);
        } else {
            $cell->appendChild($document->createElementNS(self::NS, 'x:v', (string) $value));
        }
    }

    private function date(string $date): float
    {
        return Date::PHPToExcel(new DateTimeImmutable($date.'T00:00:00Z'));
    }

    private function clock(?string $time): ?float
    {
        if ($time === null) {
            return null;
        }
        [$hour, $minute, $second] = explode(':', $time);
        return ($hour * 3600 + $minute * 60 + $second) / 86400;
    }
}
