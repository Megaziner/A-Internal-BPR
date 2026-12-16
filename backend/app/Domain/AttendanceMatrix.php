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
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
