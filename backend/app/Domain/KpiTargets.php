<?php

namespace App\Domain;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class KpiTargets
{
    public function exact(object $period, string $month, Collection $rules, Collection $people): Collection
    {
        return $period->month === $month.'-01'
            ? DB::table('kpi_targets')->whereIn('metric_id', $rules->pluck('id'))->whereIn('user_id', $people)
                ->get()->groupBy('user_id')->map(fn ($rows) => $rows->pluck('amount', 'metric_id'))
            : collect();
    }

    public function annual(int $team, int $year, Collection $keys, Collection $people): Collection
    {
        if ($keys->isEmpty() || $people->isEmpty()) {
            return collect();
        }
        return DB::table('kpi_annual_targets')->where(['team_id' => $team, 'year' => $year])
            ->whereIn('metric_key', $keys)->whereIn('user_id', $people)->get()
            ->groupBy('metric_key')->map(fn ($rows) => $rows->keyBy('user_id'));
    }

    public function recurring(int $team, string $month, Collection $keys, Collection $people): Collection
    {
        if ($keys->isEmpty() || $people->isEmpty()) {
            return collect();
        }
        return DB::table('kpi_recurring_targets')->where('team_id', $team)
            ->where('starts_on', '<=', $month.'-01')->whereIn('metric_key', $keys)->whereIn('user_id', $people)
            ->orderByDesc('starts_on')->get()->groupBy('metric_key')
            ->map(fn ($rows) => $rows->unique('user_id')->keyBy('user_id'));
    }

    public function month(int $team, string $month, object $period, Collection $rules, Collection $people): array
    {
        $keys = $rules->pluck('metric_key')->filter()->values();
        $exact = $this->exact($period, $month, $rules, $people);
        $annual = $this->annual($team, (int) $month, $keys, $people);
        $recurring = $this->recurring($team, $month, $keys, $people);
        $values = [];
        foreach ($rules as $rule) {
            foreach ($people as $person) {
                $key = $rule->metric_key ?? '';
                $explicit = $exact[$person][$rule->id] ?? null;
                $year = $annual[$key][$person] ?? null;
                $fixed = $recurring[$key][$person] ?? null;
                $values[$person][$rule->id] = match (true) {
                    $explicit !== null => ['amount' => self::number($rule, $explicit), 'source' => 'Bulan ini'],
                    $year !== null => ['amount' => self::number($rule, self::allocation($year)[(int) substr($month, 5)] ?? null), 'source' => 'Target tahunan'],
                    $fixed !== null && ($fixed->ends_on === null || $fixed->ends_on >= $month.'-01')
                        => ['amount' => self::number($rule, $fixed->amount), 'source' => 'Target tetap'],
                    default => ['amount' => null, 'source' => null],
                };
            }
        }
        return $values;
    }

    public static function number(object $rule, string|int|float|null $amount): int|float|null
    {
        if ($amount === null) {
            return null;
        }
        return TeamKpi::integerTarget($rule) ? (int) $amount : (float) $amount;
    }

    public static function allocation(?object $plan): array
    {
        return json_decode($plan?->allocation ?? '[]', true, flags: JSON_THROW_ON_ERROR);
    }

    public static function allocate(object $rule, string $amount, string $mode, array $custom): ?array
    {
        if ($mode === 'none') {
            return null;
        }
        $integer = TeamKpi::integerTarget($rule);
        $total = self::minor($amount, $integer);
        if ($mode === 'even') {
            $part = intdiv($total, 12);
            $extra = $total % 12;
            $parts = [];
            for ($i = 1; $i <= 12; $i++) {
                $parts[$i] = $part + (int) ($i <= $extra);
            }
        } else {
            $parts = [];
            for ($i = 1; $i <= 12; $i++) {
                if (!isset($custom[$i])) {
                    throw ValidationException::withMessages(['allocation' => 'Isi alokasi untuk Januari sampai Desember. Gunakan 0 bila tidak ada target.']);
                }
                $parts[$i] = self::minor((string) $custom[$i], $integer);
            }
            if (array_sum($parts) !== $total) {
                throw ValidationException::withMessages(['allocation' => 'Jumlah alokasi 12 bulan harus sama dengan target setahun.']);
            }
        }

        return array_map(fn ($part) => $integer ? (string) $part
            : intdiv($part, 100).'.'.str_pad((string) ($part % 100), 2, '0', STR_PAD_LEFT), $parts);
    }

    public static function minor(string $amount, bool $integer): int
    {
        if ($integer) {
            return (int) $amount;
        }
        [$whole, $fraction] = explode('.', $amount, 2) + [1 => ''];
        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    public function configured(int $team, string $key): bool
    {
        $identity = ['team_id' => $team, 'metric_key' => $key];
        return DB::table('kpi_recurring_targets')->where($identity)->exists()
            || DB::table('kpi_annual_targets')->where($identity)->exists();
    }

    public function saveMonthly(object $metric, int $team, string $month, array $amounts): void
    {
        $annual = $this->annual($team, (int) $month, collect([$metric->metric_key])->filter(), collect(array_keys($amounts)));
        $integer = TeamKpi::integerTarget($metric);
        foreach ($amounts as $person => $amount) {
            $plan = $annual[$metric->metric_key ?? ''][$person] ?? null;
            $allocated = self::allocation($plan)[(int) substr($month, 5)] ?? null;
            if ($amount !== null && $allocated !== null && self::minor((string) $amount, $integer) !== self::minor($allocated, $integer)) {
                throw ValidationException::withMessages(['targets' => 'Bulan ini memakai alokasi tahunan. Ubah nominal melalui pengaturan target tahunan.']);
            }
            $identity = ['metric_id' => $metric->id, 'user_id' => $person];
            if ($amount === null) {
                DB::table('kpi_targets')->where($identity)->delete();
            } else {
                DB::table('kpi_targets')->updateOrInsert($identity, ['amount' => $amount]);
            }
        }
    }

    public function exactInYear(int $team, string $key, int $year, int $person): Collection
    {
        return DB::table('kpi_targets as t')->join('kpi_metrics as m', 'm.id', '=', 't.metric_id')
            ->join('kpi_periods as p', 'p.id', '=', 'm.period_id')
            ->where(['p.team_id' => $team, 'm.metric_key' => $key, 't.user_id' => $person])
            ->whereBetween('p.month', [$year.'-01-01', $year.'-12-01'])->pluck('t.amount', 'p.month');
    }

    public function preview(int $team, int $year, object $metric, int $person, KpiPlan $plans, TeamKpi $kpi): array
    {
        $months = [];
        $applicable = [];
        for ($i = 1; $i <= 12; $i++) {
            $month = sprintf('%04d-%02d', $year, $i);
            $period = $plans->effective($team, $month);
            $rule = $plans->rules($period)->firstWhere('metric_key', $metric->metric_key);
            $applies = $period?->enabled && $rule && !$rule->retired && $rule->unit === $metric->unit
                && $kpi->roster($team, $month, $person)->isNotEmpty();
            $value = $applies ? $this->month($team, $month, $period, collect([$rule]), collect([$person]))[$person][$rule->id] : null;
            if ($applies) {
                $applicable[] = $value['amount'];
            }
            $months[$month] = $value;
        }
        $direct = $this->annual($team, $year, collect([$metric->metric_key]), collect([$person]))[$metric->metric_key][$person] ?? null;
        $total = $direct ? self::number($metric, $direct->amount) : null;
        if (!$direct && $applicable) {
            $total = $metric->method === 'balance' ? end($applicable)
                : (in_array(null, $applicable, true) ? null : array_sum($applicable));
        }
        return compact('months', 'total', 'direct');
    }
}
