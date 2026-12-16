<?php

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;

final class Shift
{
    public const BREAK_ACTIONS = ['break_start', 'break_end'];

    /** Events are ordered by effective time, then by their original sequence. */
    public static function calculate(array $events): array
    {
        $open = null;
        $seconds = 0;
        $count = 0;
        $utc = new DateTimeZone('UTC');

        foreach ($events as $event) {
            $at = new DateTimeImmutable($event['effective_at'], $utc);
            if ($event['action'] === 'break_start' && !$open) {
                $open = $at;
                $count++;
            } elseif ($event['action'] === 'break_end' && $open && $at >= $open) {
                $seconds += $at->getTimestamp() - $open->getTimestamp();
                $open = null;
            } else {
                throw new DomainException('Urutan mulai dan selesai istirahat tidak sesuai.');
            }
        }

        return [
            'status' => $open ? 'Istirahat' : ($count ? 'Selesai istirahat' : 'Belum istirahat'),
            'available' => [$open ? 'break_end' : 'break_start'],
            'break_count' => $count,
            'break_seconds' => $seconds,
        ];
    }
}
