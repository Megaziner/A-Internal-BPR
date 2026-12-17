<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Support\Collection;

final class KpiYear
{
    public function __construct(private TeamKpi $kpi, private KpiTargets $targets)
    {
    }

    public function summary(User $viewer, int $team, int $year, ?int $person): array
    {
        $today = substr(Access::today(), 0, 7);
        $metrics = [];
        $people = [];
        $monthly = [];
        $history = [];
        $latestBalance = null;
        $planKeys = [];
        for ($i = 1; $i <= 12; $i++) {
            $month = sprintf('%04d-%02d', $year, $i);
            if ($person !== null && $this->kpi->roster($team, $month, $person)->isEmpty()) {
                continue;
            }
            $data = $this->kpi->summary($viewer, $team, $month, $person, withBasis: true);
            $date = $data['balance']['date'] ?? null;
            if ($month <= $today && $date !== null && ($latestBalance === null || $date > $latestBalance)) {
                $latestBalance = $date;
            }
            foreach ($data['rows'] as $row) {
                $people[$row['id']] = $row['name'];
            }
            foreach ($data['metrics'] as $metric) {
                $key = $metric['key'];
                $old = $metrics[$key] ?? null;
                if ($old !== null && ($old['unit'] !== $metric['unit'] || ($old['method'] === 'balance') !== ($metric['method'] === 'balance'))) {
                    unset($monthly[$key], $history[$key]);
                }
                $metrics[$key] = ['id' => $key] + $metric;
                $figures = $data['totals'][$metric['id']];
                $monthly[$key][$month] = TeamKpi::figures($figures['target'], $month <= $today ? $figures['actual'] : null)
                    + ['metric' => $metric['id']];
                foreach ($metric['parts'] as $part) {
                    $planKeys[$part] = $part;
                }
                foreach ($data['rows'] as $row) {
                    $value = $row['values'][$metric['id']];
                    $history[$key][$row['id']][$month] = [
                        'actual' => $month <= $today ? $value['actual'] : null, 'target' => $value['target'], 'date' => $date,
                        'parts' => array_intersect_key($row['basis'], array_fill_keys($metric['parts'], true)),
                    ];
                }
            }
        }

        $annualPlans = $this->targets->annual($team, $year, collect($planKeys), collect(array_keys($people)));
        asort($people, SORT_NATURAL | SORT_FLAG_CASE);
        $rows = [];
        $totals = [];
        $ytd = [];
        $through = [];
        $balanceDates = [];
        foreach ($metrics as $key => $metric) {
            $byPerson = $history[$key] ?? [];
            $balance = $metric['method'] === 'balance';
            $through[$key] = collect($monthly[$key] ?? [])->filter(fn ($entry) => $entry['actual'] !== null)->keys()->last();
            if ($balance) {
                $balanceDates[$key] = collect($byPerson)->flatten(1)->pluck('date')->filter()->max();
            }
            $figures = [];
            $yearToDate = [];
            foreach ($byPerson as $id => $months) {
                $asOf = array_filter($months, fn ($month) => $month <= $today, ARRAY_FILTER_USE_KEY);
                $actual = $balance
                    ? $this->snapshot($asOf, $balanceDates[$key] ?? $latestBalance)
                    : $this->total(array_column($asOf, 'actual'), false);
                $target = $this->yearTarget($months, $annualPlans, (int) $id, $balance);
                $figures[] = $rows[$id]['values'][$key] = TeamKpi::figures($target, $actual);
                $elapsed = array_filter($asOf, fn ($month) => $through[$key] !== null && $month <= $through[$key], ARRAY_FILTER_USE_KEY);
                $comparison = $balance ? null : $this->total(array_column($elapsed, 'target'), true);
                $yearToDate[] = TeamKpi::figures($comparison, $actual);
            }
            $totals[$key] = TeamKpi::combine($figures);
            $ytd[$key] = TeamKpi::combine($yearToDate);
        }
        $ordered = [];
        foreach ($people as $id => $name) {
            if (isset($rows[$id])) {
                $ordered[] = ['id' => $id, 'name' => $name, 'values' => $rows[$id]['values']];
            }
        }

        return [
            'active' => (bool) $metrics, 'metrics' => array_values($metrics), 'rows' => $ordered,
            'totals' => $totals, 'ytd' => $ytd, 'through' => $through, 'monthly' => $monthly,
            'balance_dates' => $balanceDates, 'managed' => true,
        ];
    }

    private function yearTarget(array $months, Collection $plans, int $person, bool $balance): int|float|null
    {
        $components = [];
        foreach ($months as $value) {
            foreach ($value['parts'] as $key => $target) {
                $components[$key][] = $target;
            }
        }
        $values = [];
        foreach ($components as $key => $targets) {
            $plan = $plans[$key][$person] ?? null;
            if ($plan !== null) {
                $amount = $plan->amount + 0;
                $values[] = floor($amount) == $amount ? (int) $amount : $amount;
            } else {
                $values[] = $balance ? end($targets) : $this->total($targets, true);
            }
        }
        return $this->total($values, true);
    }

    private function snapshot(array $months, ?string $date): int|float|null
    {
        if ($date === null) {
            return null;
        }
        foreach (array_reverse($months) as $value) {
            if ($value['date'] === $date) {
                return $value['actual'];
            }
        }
        return null;
    }

    private function total(array $values, bool $complete): int|float|null
    {
        $known = array_filter($values, fn ($value) => $value !== null);
        return !$known || ($complete && count($known) !== count($values)) ? null : array_sum($known);
    }
}
