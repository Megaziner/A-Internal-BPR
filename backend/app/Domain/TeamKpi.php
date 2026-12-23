<?php

namespace App\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class TeamKpi
{
    public const PARTICIPANT_ROLES = ['petugas', 'kepala'];

    private const SAVINGS_PRODUCTS = ['TAUMAN', 'SIMPEL', 'TAMASKOT'];
    private const OTHER_SAVINGS_PRODUCT = 'Produk lain / belum terklasifikasi';

    public function __construct(private KpiPlan $plans, private KpiInputs $inputs, private KpiTargets $targets)
    {
    }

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
        return $this->assigned($team, $from, $to, $userId);
    }

    public function yearRoster(int $team, int $year, ?int $userId = null): Collection
    {
        return $this->assigned($team, $year.'-01-01', $year.'-12-31', $userId);
    }

    private function assigned(int $team, string $from, string $to, ?int $userId): Collection
    {
        return $this->assignments($from, $to)
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.team_id', $team)
            ->when($userId !== null, fn ($query) => $query->where('a.user_id', $userId))
            ->distinct()->orderBy('u.name')->orderBy('u.id')->get(['u.id', 'u.name']);
    }

    private function assignments(string $from, string $to): Builder
    {
        return DB::table('assignments as a')
            ->whereIn('a.assignment_role', self::PARTICIPANT_ROLES)
            ->where('a.starts_on', '<=', $to)
            ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $from));
    }

    public function personalTeams(User $user, string $date): array
    {
        if (!$user->hasAnyRole(self::PARTICIPANT_ROLES)) {
            return [];
        }

        return $this->assignments($date, $date)->where('a.user_id', $user->id)
            ->distinct()->orderBy('a.team_id')->pluck('a.team_id')->map(fn ($team) => (int) $team)->all();
    }

    public function personalForDate(User $user, string $date): ?array
    {
        $month = substr($date, 0, 7);
        $cards = [];
        foreach ($this->personalTeams($user, $date) as $team) {
            $personal = $this->personal($user, $team, $month);
            if ($personal !== null) {
                $cards[] = $personal;
            }
        }
        if (count($cards) <= 1) {
            return $cards[0] ?? null;
        }

        $metrics = [];
        foreach ($cards as $card) {
            foreach ($card['metrics'] as $metric) {
                $metric['label'] = $card['team'].' · '.$metric['label'];
                $metrics[] = $metric;
            }
        }

        return ['month' => $month, 'team' => 'Lintas Tim', 'metrics' => $metrics];
    }

    public function personal(User $user, int $team, string $month): ?array
    {
        $this->scope($user, $team);
        $roster = $this->roster($team, $month, $user->id);
        if ($roster->isEmpty()) {
            return null;
        }
        $data = $this->summarize($team, $month, $roster, false);
        $row = $data['rows'][0] ?? null;
        if (!$row || !$data['metrics']) {
            return null;
        }

        $teamName = DB::table('teams')->where('id', $team)->value('name');
        return [
            'month' => $month,
            'team' => $teamName,
            'metrics' => array_map(fn ($metric) => [
                'id' => $metric['id'], 'label' => $metric['label'], 'unit' => $metric['unit'], 'team_id' => $team,
            ] + $row['values'][$metric['id']], $data['metrics']),
        ];
    }

    public function summary(User $viewer, int $team, string $month, ?int $officer = null, bool $withBasis = false): array
    {
        $roster = $this->scopedPeople($viewer, $team, $month, $officer);
        return $this->summarize($team, $month, $roster, $withBasis);
    }

    private function summarize(int $team, string $month, Collection $roster, bool $withBasis): array
    {
        $period = $this->plans->effective($team, $month);
        $empty = ['active' => false, 'metrics' => [], 'rows' => [], 'totals' => [], 'ranking' => []];
        if (!$period?->enabled) {
            return $empty;
        }
        $catalogue = $this->plans->rules($period);
        $rules = $this->plans->active($catalogue);
        if ($rules->isEmpty()) {
            return array_replace($empty, ['active' => true]);
        }

        [$from, $to] = $this->dates($month);
        $officers = $roster->pluck('id');
        $componentKeys = $rules->where('method', 'combined')->flatMap(fn ($rule) => KpiPlan::components($rule));
        $baseRules = $catalogue->where('method', '!=', 'combined')->filter(
            fn ($rule) => $rules->contains('id', $rule->id) || $componentKeys->containsStrict($rule->metric_key),
        );
        $amounts = $this->actuals($team, $month, $baseRules, $officers);
        $imported = $baseRules->whereIn('method', array_keys(KpiInputs::METHODS))->isEmpty()
            ? collect() : $this->inputs->totals($team, $from, $to, $officers);
        $targets = $this->targets->month($team, $month, $period, $baseRules, $officers);
        $hasBalance = $rules->contains('method', 'balance') || (!$period->managed && $rules->contains('method', 'disbursement'));
        $balance = $hasBalance ? $this->inputs->balance($team, $from, $to, $officers) : null;
        $funding = $rules->where('method', 'funding')->pluck('id', 'choice_value');
        $dpk = !$period->managed && $funding->has(['Tabungan', 'Deposito']);
        $byKey = $baseRules->whereNotNull('metric_key')->keyBy('metric_key');
        $metrics = $rules->map(fn ($rule) => [
            'id' => $rule->id, 'label' => $rule->label, 'unit' => KpiPlan::unitKey($rule->unit), 'method' => $rule->method,
            'key' => $rule->metric_key ?? (string) $rule->id, 'summary_order' => $rule->summary_order,
            'parts' => $rule->method === 'combined' ? KpiPlan::components($rule) : [$rule->metric_key ?? (string) $rule->id],
            'product' => $rule->method === 'funding' ? $rule->choice_value : null,
        ])->all();
        if ($dpk) {
            $metrics[] = ['id' => 'dpk', 'key' => 'dpk', 'label' => 'Total DPK', 'unit' => 'Rp', 'method' => 'dpk',
                'summary_order' => null, 'product' => null, 'parts' => $baseRules->whereIn('id', $funding->values())
                    ->map(fn ($rule) => $rule->metric_key ?? (string) $rule->id)->values()->all()];
        }
        $displayed = array_fill_keys(array_column($metrics, 'id'), true);

        $rows = [];
        foreach ($roster as $person) {
            $values = [];
            $basis = [];
            foreach ($baseRules as $rule) {
                $target = $targets[$person->id][$rule->id]['amount'] ?? null;
                if ($withBasis) {
                    $basis[$rule->metric_key ?? (string) $rule->id] = $target;
                }
                $actual = $amounts[$person->id][$rule->id] ?? 0;
                if (isset(KpiInputs::METHODS[$rule->method])) {
                    $entry = $imported[KpiInputs::METHODS[$rule->method]][$person->id] ?? null;
                    $actual = match ($rule->method) {
                        'balance' => $balance['amounts'][$person->id] ?? null,
                        'disbursement' => $entry ? (int) $entry->nominal : null,
                        default => $entry ? (int) $entry->quantity : null,
                    };
                }
                $values[$rule->id] = self::figures($target, $actual);
            }
            foreach ($rules->where('method', 'combined') as $rule) {
                $values[$rule->id] = self::combine(array_map(
                    fn ($key) => $values[$byKey[$key]->id], KpiPlan::components($rule)
                ));
            }
            if ($dpk) {
                $values['dpk'] = self::combine([$values[$funding['Tabungan']], $values[$funding['Deposito']]]);
            }
            $row = ['id' => $person->id, 'name' => $person->name, 'values' => array_intersect_key($values, $displayed)];
            $rows[] = $withBasis ? $row + ['basis' => $basis] : $row;
        }

        $totals = [];
        foreach ($metrics as $metric) {
            $totals[$metric['id']] = self::combine(array_map(fn ($row) => $row['values'][$metric['id']], $rows));
        }

        $credit = collect($metrics)->firstWhere('method', 'disbursement');
        $fundingTotal = collect($metrics)->first(fn ($metric) => $metric['method'] === 'combined' && mb_strtolower($metric['label']) === 'total dpk');
        $rankMetric = $dpk ? $metrics[array_key_last($metrics)] : ($fundingTotal ?? $credit ?? $metrics[0]);
        $ranking = [];
        foreach ($rows as $row) {
            $score = $row['values'][$rankMetric['id']];
            if ($score['percent'] !== null) {
                $ranking[] = ['id' => $row['id'], 'name' => $row['name']] + $score;
            }
        }
        usort($ranking, fn ($a, $b) => ($b['percent'] <=> $a['percent']) ?: ($b['actual'] <=> $a['actual']) ?: ($a['id'] <=> $b['id']));

        return ['active' => true, 'metrics' => $metrics, 'rows' => $rows, 'totals' => $totals,
            'rank_metric' => $rankMetric, 'ranking' => array_slice($ranking, 0, 5),
            'balance' => $balance, 'managed' => (bool) $period->managed];
    }

    public static function integerTarget(object $rule): bool
    {
        return $rule->unit === 'Rp' || in_array($rule->method, ['count', 'customers', 'loan_count'], true);
    }

    private function scopedPeople(User $viewer, int $team, string $month, ?int $officer): Collection
    {
        $own = $this->scope($viewer, $team);
        abort_if($own !== null && $officer !== null && $officer !== $own, 403);
        $people = $this->roster($team, $month, $own ?? $officer);
        abort_if($officer !== null && $people->isEmpty(), 404);
        return $people;
    }

    private function scope(User $viewer, int $team): ?int
    {
        abort_unless($viewer->active, 403);
        if ($viewer->hasRole('petugas')) {
            return $viewer->id;
        }

        abort_unless(Access::canViewOperations($viewer), 403);
        abort_if($viewer->hasRole('kepala') && !$viewer->hasAnyRole(['admin', 'manajemen'])
            && !in_array($team, array_map('intval', Access::teams($viewer)), true), 403);
        return null;
    }

    private function reportRows(int $team, string $from, string $to, Collection $officers, Collection $types): Builder
    {
        return DB::table('reports as r')
            ->join('revisions as v', fn ($join) => $join->on('v.report_id', '=', 'r.id')->on('v.version', '=', 'r.version'))
            ->where('r.team_id', $team)->whereBetween('r.work_date', [$from, $to])->whereIn('r.user_id', $officers)
            ->whereIn('r.type_id', $types)->whereIn('r.status', [Reports::RECORDED, 'Dikirim', 'Disetujui']);
    }

    private function actuals(int $team, string $month, Collection $rules, Collection $officers): array
    {
        [$from, $to] = $this->dates($month);
        $byType = $rules->whereNotNull('activity_type_id')->groupBy('activity_type_id');
        $reports = $this->reportRows($team, $from, $to, $officers, $byType->keys())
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

    public function sources(User $viewer, int $team, string $month, string $metricId, ?int $officer, int $page): array
    {
        $people = $this->scopedPeople($viewer, $team, $month, $officer)->pluck('name', 'id');
        [$metric, $selected] = $this->selection($team, $month, $metricId);
        [$from, $to] = $this->dates($month);
        $showSavings = $metric->method === 'sum' && $metric->activity_type_id !== null
            && $metric->choice_key === null && KpiPlan::unitKey($metric->unit) === 'Rp'
            && mb_strtolower(trim($metric->label)) === 'tabungan';
        $entries = collect($this->entries($team, $from, $to, $people, $selected, splitSavings: $showSavings))
            ->sortByDesc('date')->values();
        $savings = null;
        if ($showSavings) {
            $totals = $entries->groupBy('product')->map(fn (Collection $group) => round($group->sum('amount'), 2));
            $savings = array_replace(array_fill_keys(self::SAVINGS_PRODUCTS, 0), $totals->all());
        }

        $perPage = 25;
        $rows = (new LengthAwarePaginator($entries->forPage($page, $perPage), $entries->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'source_page',
        ]))->withQueryString();
        return compact('metric', 'rows', 'savings');
    }

    public function trend(User $viewer, int $team, string $month, string $metricId, ?int $officer): array
    {
        $people = $this->scopedPeople($viewer, $team, $month, $officer)->pluck('name', 'id');
        [$metric, $selected] = $this->selection($team, $month, $metricId);
        [$from, $to] = $this->dates($month);
        $days = [];
        foreach ($this->entries($team, $from, $to, $people, $selected, true) as $entry) {
            $days[$entry['date']] = ($days[$entry['date']] ?? 0) + $entry['amount'];
        }
        ksort($days);
        if ($metric->method === 'balance') {
            return array_map(fn ($day, $value) => ['date' => $day, 'value' => $value], array_keys($days), array_values($days));
        }
        if ($days === []) {
            return [];
        }

        $points = [];
        $running = 0;
        $end = min($to, Access::today());
        for ($day = CarbonImmutable::parse($from, 'Asia/Makassar'); $day->toDateString() <= $end; $day = $day->addDay()) {
            $date = $day->toDateString();
            $running += $days[$date] ?? 0;
            $points[] = ['date' => $date, 'value' => round($running, 2)];
        }
        return $points;
    }

    private function selection(int $team, string $month, string $metricId): array
    {
        $period = $this->plans->effective($team, $month);
        abort_unless($period?->enabled, 404);
        $catalogue = $this->plans->rules($period);
        $rules = $this->plans->active($catalogue);
        if ($metricId === 'dpk' && !$period->managed) {
            $selected = $rules->where('method', 'funding')->whereIn('choice_value', ['Tabungan', 'Deposito']);
            abort_unless($selected->pluck('id', 'choice_value')->has(['Tabungan', 'Deposito']), 404);
            return [(object) ['label' => 'Total DPK', 'unit' => 'Rp', 'method' => 'dpk'], $selected];
        }
        $metric = $metricId === 'dpk'
            ? $rules->where('method', 'combined')->first(fn ($rule) => mb_strtolower($rule->label) === 'total dpk')
            : $rules->first(fn ($rule) => (string) $rule->id === $metricId);
        abort_unless($metric, 404);
        return [$metric, $metric->method === 'combined'
            ? $catalogue->where('retired', false)->whereIn('metric_key', KpiPlan::components($metric)) : collect([$metric])];
    }

    private function entries(int $team, string $from, string $to, Collection $people, Collection $selected,
        bool $snapshots = false, bool $splitSavings = false): iterable
    {
        $imports = $selected->whereIn('method', array_keys(KpiInputs::METHODS))->groupBy(fn ($rule) => KpiInputs::METHODS[$rule->method]);
        foreach ($imports as $kind => $metrics) {
            $query = $this->inputs->query($team, $kind)->whereBetween('work_date', [$from, $to]);
            if ($kind === 'balance' && !$snapshots) {
                $query->where('work_date', (clone $query)->max('work_date'));
            }
            foreach ($query->whereIn('user_id', $people->keys())->orderByDesc('work_date')->orderByDesc('id')->cursor() as $entry) {
                $amount = $metrics->sum(fn ($rule) => in_array($rule->method, ['balance', 'disbursement'], true) ? (int) $entry->amount : 1);
                yield ['date' => $entry->work_date, 'name' => $people[$entry->user_id], 'reference' => $entry->reference ?? $metrics->first()->label,
                    'amount' => $amount, 'report' => null];
            }
        }

        $byType = $selected->whereNotNull('activity_type_id')->groupBy('activity_type_id');
        $reports = $this->reportRows($team, $from, $to, $people->keys(), $byType->keys())
            ->join('activity_types as t', 'r.type_id', '=', 't.id')->orderByDesc('r.work_date')->orderByDesc('r.id')
            ->select('r.id', 'r.work_date', 'r.user_id', 'r.type_id', 'v.payload', 't.label')->cursor();
        foreach ($reports as $report) {
            $payload = json_decode($report->payload, true) ?? [];
            $amount = $byType[$report->type_id]->sum(fn ($rule) => $this->contribution($rule, $payload));
            if ($amount != 0) {
                $entry = ['date' => $report->work_date, 'name' => $people[$report->user_id], 'reference' => $report->label,
                    'amount' => $amount, 'report' => $report->id];
                if ($splitSavings) {
                    $product = $payload['jenis_produk'] ?? null;
                    $product = is_string($product) ? mb_strtoupper(trim($product)) : '';
                    $entry['product'] = in_array($product, self::SAVINGS_PRODUCTS, true)
                        ? $product : self::OTHER_SAVINGS_PRODUCT;
                }
                yield $entry;
            }
        }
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

    public static function figures(int|float|null $target, int|float|null $actual): array
    {
        $gap = $target === null || $actual === null ? null : $actual - $target;
        return [
            'target' => $target,
            'actual' => is_float($actual) ? round($actual, 2) : $actual,
            'gap' => is_float($gap) ? round($gap, 2) : $gap,
            'percent' => $target > 0 && $actual !== null ? $actual / $target * 100 : null,
        ];
    }

    public static function combine(array $values): array
    {
        $pending = array_filter($values, fn ($value) => $value['target'] === null);
        $actuals = array_filter(array_column($values, 'actual'), fn ($value) => $value !== null);
        return self::figures(!$values || $pending ? null : array_sum(array_column($values, 'target')),
            !$actuals ? null : array_sum($actuals));
    }

    private function dates(string $month): array
    {
        $date = CarbonImmutable::parse($month.'-01', 'Asia/Makassar');
        return [$date->toDateString(), $date->endOfMonth()->toDateString()];
    }
}
