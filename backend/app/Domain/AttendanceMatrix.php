<?php
namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

final class AttendanceMatrix
{
    public const STATUSES = [
        'active' => 'Sedang istirahat',
        'unfinished' => 'Belum selesai',
        'complete' => 'Selesai',
    ];

    public static function status(string $date, ?string $end, string $today): string
    {
        return $end !== null ? 'complete' : ($date === $today ? 'active' : 'unfinished');
    }

    public static function seconds(string $start, ?string $end): ?int
    {
        return $end === null ? null : max(0, strtotime($end.' UTC') - strtotime($start.' UTC'));
    }

    public static function days(string $from, string $to, bool $weekdays): array
    {
        $days = [];
        for ($at = new DateTimeImmutable($from); $at->format('Y-m-d') <= $to; $at = $at->modify('+1 day')) {
            if (!$weekdays || (int) $at->format('N') <= 5) {
                $days[] = $at->format('Y-m-d');
            }
        }
        return $days;
    }

    public static function time(?string $utc): ?string
    {
        return $utc === null ? null : (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Makassar'))->format('H:i:s');
    }

    public static function duration(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
    }

    public static function key(object $row): string
    {
        return $row->user_id.':'.$row->team_id;
    }

    /**
     * The roster uses dated assignments. Historical rows keep their original team
     * even if an employee is transferred or their account is later disabled.
     */
    public static function assemble(array $days, iterable $roster, iterable $segments, ?string $status = null, ?string $today = null): array
    {
        $rows = $breakDetails = [];
        foreach ($roster as $person) {
            $key = self::key($person);
            $rows[$key] ??= ['name'=>$person->name, 'team'=>$person->team_name, 'cells'=>[]];
            foreach ($days as $day) {
                if ($person->starts_on <= $day && ($person->ends_on === null || $person->ends_on >= $day)) {
                    $rows[$key]['cells'][$day] ??= [];
                }
            }
        }
        $numbers = [];
        foreach ($segments as $segment) {
            $key = self::key($segment);
            $date = $segment->work_date;
            $number = $numbers[$key][$date] = ($numbers[$key][$date] ?? 0) + 1;
            $state = self::status($date, $segment->ended_at, $today ?? '');
            if ($status !== null && $state !== $status) {
                continue;
            }
            $rows[$key] ??= ['name'=>$segment->name, 'team'=>$segment->team_name, 'cells'=>[]];
            $rows[$key]['cells'][$segment->work_date] ??= [];
            $seconds = self::seconds($segment->started_at, $segment->ended_at);
            $cell = &$rows[$key]['cells'][$segment->work_date];
            $cell['break_count'] = ($cell['break_count'] ?? 0) + 1;
            $cell['break_total'] = ($cell['break_total'] ?? 0) + ($seconds ?? 0);
            $cell['open'] = ($cell['open'] ?? false) || $seconds === null;
            $breakDetails[] = ['date'=>$segment->work_date,'name'=>$segment->name,'team'=>$segment->team_name,
                'number'=>$number,'status'=>self::STATUSES[$state],'start'=>self::time($segment->started_at),'end'=>self::time($segment->ended_at),'seconds'=>$seconds,
                'start_photo'=>$segment->start_photo??null,'end_photo'=>$segment->end_photo??null];
            unset($cell);
        }
        foreach ($rows as &$r) {
            $r['break_count'] = $r['break_total'] = $r['break_open'] = 0;
            foreach ($r['cells'] as $cell) {
                $r['break_count'] += $cell['break_count'] ?? 0;
                $r['break_total'] += $cell['break_total'] ?? 0;
                $r['break_open'] += (int)($cell['open'] ?? false);
            }
        }
        unset($r);
        uasort($rows, fn($a,$b)=>strnatcasecmp($a['name'],$b['name']) ?: strnatcasecmp($a['team'],$b['team']));
        return ['days'=>$days, 'rows'=>array_values($rows), 'breaks'=>$breakDetails];
    }
}
