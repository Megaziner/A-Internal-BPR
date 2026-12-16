<?php

namespace App\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class TeamKpi
{
    public function period(int $team, string $month): ?object
    {
        return DB::table('kpi_periods')->where(['team_id' => $team, 'month' => $month.'-01'])->first();
    }

    public function metrics(int $period): Builder
    {
        return DB::table('kpi_metrics')->where('period_id', $period);
    }

    public function roster(int $team, string $month, ?int $userId = null): Collection
    {
        [$from, $to] = $this->dates($month);
        return DB::table('assignments as a')->join('users as u', 'u.id', '=', 'a.user_id')
            ->where(['a.team_id' => $team, 'a.assignment_role' => 'petugas'])
            ->where('a.starts_on', '<=', $to)
            ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $from))
            ->when($userId !== null, fn ($query) => $query->where('a.user_id', $userId))
            ->distinct()->orderBy('u.name')->orderBy('u.id')->get(['u.id', 'u.name']);
    }

    public function personal(User $user, int $team, string $month): ?array
    {
        $data = $this->summary($user, $team, $month);
        $row = $data['rows'][0] ?? null;
        if (!$row || !$data['metrics']) {
            return null;
        }

        $teamName = DB::table('teams')->where('id', $team)->value('name');
        return [
            'month' => $month,
            'team' => $teamName,
            'metrics' => array_map(fn ($metric) => [
                'label' => $metric['label'], 'unit' => $metric['unit'],
            ] + $row['values'][$metric['id']], $data['metrics']),
        ];
    }

    public function summary(User $viewer, int $team, string $month): array
    {
        $period = $this->period($team, $month);
        $empty = ['active' => false, 'metrics' => [], 'rows' => [], 'totals' => [], 'ranking' => []];
        if (!$period?->enabled) {
            return $empty;
        }
        if ($viewer->hasRole('petugas')) {
            $onlyUser = $viewer->id;
        } else {
            abort_unless(Access::canViewOperations($viewer), 403);
            abort_if($viewer->hasRole('kepala') && !$viewer->hasAnyRole(['admin', 'manajemen'])
                && !in_array($team, array_map('intval', Access::teams($viewer)), true), 403);
            $onlyUser = null;
        }

        $rules = $this->metrics($period->id)->where('enabled', true)->orderBy('id')->get();
        if ($rules->isEmpty()) {
            return array_replace($empty, ['active' => true]);
        }

        $roster = $this->roster($team, $month, $onlyUser);
        $amounts = $this->actuals($team, $month, $rules, $roster->pluck('id'));
        $targets = DB::table('kpi_targets')->whereIn('metric_id', $rules->pluck('id'))->whereIn('user_id', $roster->pluck('id'))
            ->get()->groupBy('user_id')->map(fn ($rows) => $rows->pluck('amount', 'metric_id'));
        $funding = $rules->where('method', 'funding')->pluck('id', 'choice_value');
        $dpk = $funding->has(['Tabungan', 'Deposito']);
        $metrics = $rules->map(fn ($rule) => ['id' => $rule->id, 'label' => $rule->label, 'unit' => $rule->unit])->all();
        if ($dpk) {
            $metrics[] = ['id' => 'dpk', 'label' => 'Total DPK', 'unit' => 'Rp'];
        }

        $rows = [];
        foreach ($roster as $person) {
            $values = [];
            foreach ($rules as $rule) {
                $target = $targets[$person->id][$rule->id] ?? null;
                $target = $target === null ? null : ($rule->unit === 'Rp' || $rule->method === 'count' ? (int) $target : (float) $target);
                $values[$rule->id] = $this->figures($target, $amounts[$person->id][$rule->id] ?? 0);
            }
            if ($dpk) {
                $values['dpk'] = $this->combine([$values[$funding['Tabungan']], $values[$funding['Deposito']]]);
            }
            $rows[] = ['id' => $person->id, 'name' => $person->name, 'values' => $values];
        }

        $totals = [];
        foreach ($metrics as $metric) {
            $totals[$metric['id']] = $this->combine(array_map(fn ($row) => $row['values'][$metric['id']], $rows));
        }

        $rankMetric = $dpk ? $metrics[array_key_last($metrics)] : $metrics[0];
        $ranking = [];
        foreach ($rows as $row) {
            $score = $row['values'][$rankMetric['id']];
            if ($score['percent'] !== null) {
                $ranking[] = ['id' => $row['id'], 'name' => $row['name']] + $score;
            }
        }
        usort($ranking, fn ($a, $b) => ($b['percent'] <=> $a['percent']) ?: ($b['actual'] <=> $a['actual']) ?: ($a['id'] <=> $b['id']));

        return ['active' => true, 'metrics' => $metrics, 'rows' => $rows, 'totals' => $totals,
            'rank_metric' => $rankMetric, 'ranking' => array_slice($ranking, 0, 5)];
    }

    private function actuals(int $team, string $month, Collection $rules, Collection $officers): array
    {
        [$from, $to] = $this->dates($month);
        $byType = $rules->groupBy('activity_type_id');
        $reports = DB::table('reports as r')
            ->join('revisions as v', fn ($join) => $join->on('v.report_id', '=', 'r.id')->on('v.version', '=', 'r.version'))
            ->where('r.team_id', $team)->whereBetween('r.work_date', [$from, $to])->whereIn('r.user_id', $officers)
            ->whereIn('r.type_id', $byType->keys())->whereIn('r.status', [Reports::RECORDED, 'Dikirim', 'Disetujui'])
            ->select('r.user_id', 'r.type_id', 'v.payload')->cursor();

        $totals = [];
        foreach ($reports as $report) {
            $payload = json_decode($report->payload, true) ?? [];
            foreach ($byType[$report->type_id] as $rule) {
                $amount = $this->contribution($rule, $payload);
                $totals[$report->user_id][$rule->id] = ($totals[$report->user_id][$rule->id] ?? 0) + $amount;
            }
        }
        return $totals;
    }

    private function contribution(object $rule, array $payload): int|float
    {
        if ($rule->method === 'funding') {
            return FundingKpi::amount($payload, $rule->choice_value);
        }
        if ($rule->choice_key !== null && ($payload[$rule->choice_key] ?? null) !== $rule->choice_value) {
            return 0;
        }
        if ($rule->method === 'count') {
            return 1;
        }
        $value = $payload[$rule->number_key] ?? null;
        return is_numeric($value) && is_finite((float) $value) ? round((float) $value, 2) : 0;
    }

    private function figures(int|float|null $target, int|float $actual): array
    {
        $gap = $target === null ? null : $actual - $target;
        return [
            'target' => $target,
            'actual' => is_float($actual) ? round($actual, 2) : $actual,
            'gap' => is_float($gap) ? round($gap, 2) : $gap,
            'percent' => $target > 0 ? $actual / $target * 100 : null,
        ];
    }

    private function combine(array $values): array
    {
        $pending = array_filter($values, fn ($value) => $value['target'] === null);
        return $this->figures(!$values || $pending ? null : array_sum(array_column($values, 'target')),
            array_sum(array_column($values, 'actual')));
    }

    private function dates(string $month): array
    {
        $date = CarbonImmutable::parse($month.'-01', 'Asia/Makassar');
        return [$date->toDateString(), $date->endOfMonth()->toDateString()];
    }
}
