<?php

namespace App\Domain;

use Illuminate\Support\Collection;

final class KpiBoard
{
    public static function roles(Collection $metrics): Collection
    {
        return $metrics->mapWithKeys(function (array $metric) {
            $label = mb_strtolower(trim($metric['label']));
            $role = match ($metric['method']) {
                'disbursement', 'loan_count', 'balance', 'customers' => $metric['method'],
                'dpk' => 'dpk',
                'funding' => mb_strtolower($metric['product'] ?? ''),
                default => match ($label) {
                    'total dpk' => $metric['method'] === 'combined' ? 'dpk' : null,
                    'tabungan', 'deposito' => $metric['unit'] === 'Rp' ? $label : null,
                    'nasabah baru' => 'customers',
                    default => null,
                },
            };
            return $role ? [$role => $metric] : [];
        });
    }

    public static function cards(Collection $metrics, Collection $roles, bool $funding): array
    {
        $slots = $metrics->filter(fn ($metric) => (int) $metric['summary_order'] > 0)
            ->keyBy('summary_order')->all();
        $standard = $funding ? ['tabungan', 'deposito', 'dpk', 'customers'] : ['disbursement', 'loan_count', 'balance'];
        foreach ($standard as $i => $role) {
            $metric = $roles->get($role);
            if (!isset($slots[$i+1]) && $metric && $metric['summary_order'] === null) {
                $slots[$i+1] = $metric;
            }
        }
        $shown = array_column($slots, 'id');
        $available = $metrics->whereNull('summary_order')->whereNotIn('id', $shown)->values();
        for ($i = 1; $i <= 4 && $available->isNotEmpty(); $i++) {
            if (!isset($slots[$i])) {
                $slots[$i] = $available->shift();
            }
        }
        ksort($slots);
        return array_values($slots);
    }

    public static function coverage(array $rows, int|string $metric): array
    {
        $stats = ['people' => 0, 'targets' => 0, 'target_sum' => 0, 'comparable' => 0, 'achieved' => 0];
        foreach ($rows as $row) {
            $value = $row['values'][$metric] ?? null;
            if ($value === null) {
                continue;
            }
            $stats['people']++;
            if ($value['target'] !== null) {
                $stats['targets']++;
                $stats['target_sum'] += $value['target'];
            }
            if ($value['percent'] !== null) {
                $stats['comparable']++;
                $stats['achieved'] += (int) ($value['percent'] >= 100);
            }
        }
        return $stats;
    }

    public static function ranked(array $rows, int|string|null $id): array
    {
        usort($rows, function ($a, $b) use ($id) {
            $left = $a['values'][$id] ?? [];
            $right = $b['values'][$id] ?? [];
            return (($right['percent'] ?? -INF) <=> ($left['percent'] ?? -INF))
                ?: (($right['actual'] ?? -INF) <=> ($left['actual'] ?? -INF))
                ?: strnatcasecmp($a['name'], $b['name']);
        });
        return $rows;
    }
}
