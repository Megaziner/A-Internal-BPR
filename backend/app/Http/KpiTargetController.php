<?php

namespace App\Http;

use App\Domain\{Access, KpiPlan, KpiTargets, TeamKpi};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

final class KpiTargetController
{
    public function __invoke(Request $request, KpiPlan $plans, KpiTargets $targets, TeamKpi $kpi, string $key): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'team_id' => 'required|integer|exists:teams,id', 'month' => 'required|date_format:Y-m',
            'target_user' => 'required|integer|min:1', 'target_kind' => 'required|in:fixed,annual',
            'action' => 'required|in:save,remove',
            'starts_on' => 'nullable|date_format:Y-m', 'ends_on' => 'nullable|date_format:Y-m|after_or_equal:starts_on',
            'allocation_mode' => 'nullable|in:none,even,custom',
        ]);
        $team = (int) $data['team_id'];
        $person = (int) $data['target_user'];
        $month = $data['month'];
        $year = (int) $month;
        $fixed = $data['target_kind'] === 'fixed';
        $start = $data['starts_on'] ?? $month;
        $identity = ['team_id' => $team, 'metric_key' => $key, 'user_id' => $person];

        DB::transaction(function () use ($request, $plans, $targets, $kpi, $data, $team, $person, $month, $year, $fixed, $start, $identity, $key) {
            DB::table('teams')->where('id', $team)->lockForUpdate()->first();
            $metric = $plans->rules($plans->effective($team, $month))->firstWhere('metric_key', $key);
            abort_if(!$metric || $metric->retired || $metric->method === 'combined', 404);
            $members = $fixed ? $kpi->roster($team, $start, $person) : $kpi->yearRoster($team, $year, $person);
            $table = $fixed ? 'kpi_recurring_targets' : 'kpi_annual_targets';
            $record = $identity + ($fixed ? ['starts_on' => $start.'-01'] : ['year' => $year]);
            if ($data['action'] === 'remove') {
                abort_unless(DB::table($table)->where($record)->delete(), 404);
                Access::audit($request->user(), 'Hapus aturan target KPI', $metric->id);
                return;
            }
            if ($members->isEmpty()) {
                throw ValidationException::withMessages(['target_user' => 'Pilih petugas yang ditugaskan pada periode target.']);
            }
            if ($fixed) {
                $scheduled = $plans->rules($plans->effective($team, $start))->firstWhere('metric_key', $key);
                if (!$scheduled || $scheduled->retired || $scheduled->unit !== $metric->unit) {
                    throw ValidationException::withMessages(['starts_on' => 'Indikator harus tersedia pada bulan mulai target.']);
                }
            }

            $integer = TeamKpi::integerTarget($metric);
            $rule = [$integer ? 'integer' : 'decimal:0,2', 'min:0', 'max:999999999999999'];
            $amount = $request->validate(['amount' => ['required', ...$rule], 'allocation' => 'nullable|array|max:12',
                'allocation.*' => ['nullable', ...$rule]]);
            $total = (string) $amount['amount'];
            if ($fixed) {
                DB::table($table)->updateOrInsert($record, ['amount' => $total,
                    'ends_on' => isset($data['ends_on']) ? $data['ends_on'].'-01' : null]);
            } else {
                $mode = $data['allocation_mode'] ?? 'none';
                if ($metric->method === 'balance' && $mode !== 'none') {
                    throw ValidationException::withMessages(['allocation_mode' => 'Target baki debet adalah target posisi. Gunakan target tahunan tanpa pembagian.']);
                }
                $allocation = KpiTargets::allocate($metric, $total, $mode, $amount['allocation'] ?? []);
                if ($allocation !== null) {
                    foreach ($targets->exactInYear($team, $key, $year, $person) as $date => $explicit) {
                        if (KpiTargets::minor((string) $explicit, $integer) !== KpiTargets::minor($allocation[(int) substr($date, 5, 2)], $integer)) {
                            throw ValidationException::withMessages(['allocation' => 'Target khusus untuk '.substr($date, 0, 7).' berbeda dari alokasi. Samakan alokasi atau kosongkan target khusus bulan itu dahulu.']);
                        }
                    }
                }
                DB::table($table)->updateOrInsert($record, ['amount' => $total, 'allocation_mode' => $mode,
                    'allocation' => $allocation === null ? null : json_encode($allocation, JSON_THROW_ON_ERROR)]);
            }
            Access::audit($request->user(), 'Simpan aturan target KPI', $metric->id);
        }, 3);

        return redirect('/panel/ringkasan?'.http_build_query([
            'tab' => 'pengaturan-kpi', 'team_id' => $team, 'month' => $month, 'mode' => 'target', 'key' => $key,
            'target_kind' => $data['target_kind'], 'target_user' => $person,
        ]))->with('notice', $data['action'] === 'remove' ? 'Aturan target dihapus.' : 'Aturan target disimpan.');
    }
}
