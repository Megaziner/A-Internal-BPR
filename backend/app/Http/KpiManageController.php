<?php

namespace App\Http;

use App\Domain\{Access, FundingKpi, KpiInputs, KpiPlan, KpiTargets, TeamKpi};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class KpiManageController
{
    public const OFFICIAL = [
        'disbursement' => ['Pencairan kredit', 'Rp'],
        'loan_count' => ['Jumlah transaksi kredit cair', 'transaksi'],
        'customers' => ['Nasabah baru', 'nasabah'],
        'balance' => ['Posisi baki debet', 'Rp'],
    ];

    public function save(Request $request, KpiPlan $plans, ?string $key = null): RedirectResponse
    {
        [$team, $month] = $this->context($request);
        $data = $request->validate([
            'label' => 'required|string|max:80',
            'source_type' => 'required|in:report,funding,official,combined',
            'unit' => 'nullable|required_if:source_type,report|string|max:24',
            'enabled' => 'required|boolean',
            'summary_order' => 'nullable|integer|between:0,4',
            'calculation' => 'nullable|required_if:source_type,report|in:count,sum',
            'form_id' => 'nullable|required_if:source_type,report|ulid',
            'filter' => 'nullable|string|max:145',
            'number_key' => 'nullable|string|max:40',
            'product' => ['nullable', 'required_if:source_type,funding', Rule::in(array_values(FundingKpi::PRODUCTS))],
            'official' => ['nullable', 'required_if:source_type,official', Rule::in(array_keys(self::OFFICIAL))],
            'components' => 'nullable|required_if:source_type,combined|array|min:2|max:8',
            'components.*' => 'ulid|distinct',
        ]);

        DB::transaction(function () use ($team, $month, $data, $key, $request, $plans) {
            $this->lockTeam($team);
            $period = $plans->open($team, $month);
            $metric = $key ? $this->metric($period, $key) : null;
            abort_if($metric?->retired, 409, 'Pulihkan indikator sebelum mengubahnya.');
            if (DB::table('kpi_metrics')->where('period_id', $period->id)->where('label', $data['label'])
                ->when($metric, fn ($query) => $query->where('id', '!=', $metric->id))->exists()) {
                throw ValidationException::withMessages(['label' => 'Nama ini sudah dipakai di tim, termasuk di arsip.']);
            }

            $source = match ($data['source_type']) {
                'report' => $plans->validateFormRule($plans->forms($team, $metric?->activity_type_id), $data) + ['unit' => $data['unit']],
                'funding' => [
                    'method' => 'funding', 'unit' => 'Rp', 'choice_key' => 'produk',
                    'choice_value' => $data['product'], 'number_key' => 'nominal_dana',
                    'activity_type_id' => ($metric?->method === 'funding' ? $metric->activity_type_id : null)
                        ?? FundingKpi::activity($team, $request->user()->id),
                ],
                'official' => ['method' => $data['official'], 'unit' => self::OFFICIAL[$data['official']][1]],
                'combined' => $this->combine($plans, $period, $data['components'], $key),
            };
            if ($metric) {
                $this->validateChange($plans, $period, $metric, $source);
            }

            $values = $source + [
                'label' => $data['label'], 'enabled' => (bool) $data['enabled'],
                'activity_type_id' => null, 'choice_key' => null, 'choice_value' => null,
                'number_key' => null, 'component_keys' => null,
            ];
            if (array_key_exists('summary_order', $data)) {
                $values['summary_order'] = $data['summary_order'];
                if ($data['summary_order'] > 0) {
                    DB::table('kpi_metrics')->where('period_id', $period->id)
                        ->where('summary_order', $data['summary_order'])
                        ->when($metric, fn ($query) => $query->where('id', '!=', $metric->id))
                        ->update(['summary_order' => 0]);
                }
            }
            if ($metric) {
                DB::table('kpi_metrics')->where('id', $metric->id)->update($values);
                $id = $metric->id;
            } else {
                $id = DB::table('kpi_metrics')->insertGetId($values + ['period_id' => $period->id, 'metric_key' => Access::id()]);
            }
            Access::audit($request->user(), $metric ? 'Ubah indikator KPI' : 'Tambah indikator KPI', $id);
        }, 3);

        return $this->back($team, $month, $key ? 'Perubahan indikator disimpan.' : 'Indikator ditambahkan.');
    }

    public function state(Request $request, KpiPlan $plans, string $key): RedirectResponse
    {
        [$team, $month] = $this->context($request);
        $action = $request->validate(['action' => 'required|in:activate,deactivate,archive,restore'])['action'];
        $deleted = DB::transaction(function () use ($team, $month, $action, $key, $request, $plans) {
            $this->lockTeam($team);
            $period = $plans->open($team, $month);
            $metric = $this->metric($period, $key);
            abort_if((bool) $metric->retired && $action !== 'restore', 409, 'Indikator sudah diarsipkan.');
            if ($action === 'archive' && $this->unusedDraft($period, $metric)) {
                Access::audit($request->user(), 'Hapus draf indikator KPI', $metric->id);
                DB::table('kpi_metrics')->where('id', $metric->id)->delete();
                return true;
            }
            DB::table('kpi_metrics')->where('id', $metric->id)->update([
                'retired' => $action === 'archive', 'enabled' => $action === 'activate',
            ]);
            Access::audit($request->user(), match ($action) {
                'activate' => 'Aktifkan indikator KPI',
                'deactivate' => 'Nonaktifkan indikator KPI',
                'archive' => 'Arsipkan indikator KPI',
                'restore' => 'Pulihkan indikator KPI',
            }, $metric->id);
            return false;
        }, 3);

        return $this->back($team, $month, match ($action) {
            'archive' => $deleted ? 'Draf indikator dihapus.' : 'Indikator dihapus dari daftar KPI periode ini dan tersedia di arsip.',
            'restore' => 'Indikator dipulihkan. Aktifkan untuk menampilkannya di dashboard.',
            default => 'Status indikator disimpan.',
        });
    }

    private function unusedDraft(object $period, object $metric): bool
    {
        if ($metric->enabled || in_array($metric->method, ['combined', 'funding'], true)
            || DB::table('kpi_targets')->where('metric_id', $metric->id)->exists()
            || app(KpiTargets::class)->configured($period->team_id, $metric->metric_key)
            || DB::table('kpi_metrics')->where('metric_key', $metric->metric_key)->where('id', '!=', $metric->id)->exists()
            || DB::table('kpi_metrics')->where('component_keys', 'like', '%"'.$metric->metric_key.'"%')->exists()) {
            return false;
        }
        if ($metric->activity_type_id) {
            return !DB::table('reports')->where(['team_id' => $period->team_id, 'type_id' => $metric->activity_type_id])
                ->where('work_date', 'like', substr($period->month, 0, 7).'-%')->exists();
        }
        $kind = KpiInputs::METHODS[$metric->method] ?? null;
        return $kind && !DB::table('kpi_source_rows')->where(['team_id' => $period->team_id, 'kind' => $kind])
            ->where('work_date', 'like', substr($period->month, 0, 7).'-%')->exists();
    }

    public function targets(Request $request, TeamKpi $kpi, KpiPlan $plans, string $key): RedirectResponse
    {
        [$team, $month] = $this->context($request);
        DB::transaction(function () use ($team, $month, $key, $request, $plans, $kpi) {
            $this->lockTeam($team);
            $metric = $this->metric($plans->open($team, $month), $key);
            abort_if($metric->retired || $metric->method === 'combined', 422, 'Atur target pada indikator sumber yang tersedia.');
            $data = $request->validate([
                'targets' => 'required|array',
                'targets.*' => ['nullable', TeamKpi::integerTarget($metric) ? 'integer' : 'decimal:0,2', 'min:0', 'max:999999999999999'],
            ]);
            $people = $kpi->roster($team, $month)->pluck('id')->map(fn ($id) => (int) $id);
            foreach ($data['targets'] as $userId => $amount) {
                if (!ctype_digit((string) $userId) || !$people->containsStrict((int) $userId)) {
                    throw ValidationException::withMessages(['targets' => 'Petugas harus ditugaskan pada tim untuk bulan ini.']);
                }
            }
            app(KpiTargets::class)->saveMonthly($metric, $team, $month, $data['targets']);
            Access::audit($request->user(), 'Simpan target KPI', $metric->id);
        }, 3);
        return $this->back($team, $month, 'Target bulan ini disimpan.');
    }

    public function import(Request $request, KpiPlan $plans, KpiInputs $inputs, string $key): RedirectResponse
    {
        [$team, $month] = $this->context($request);
        $request->validate(['source' => 'required|file|extensions:xlsx,csv|max:2048']);
        $result = DB::transaction(function () use ($team, $month, $key, $request, $plans, $inputs) {
            $this->lockTeam($team);
            $period = $plans->open($team, $month);
            $metric = $this->metric($period, $key);
            $kind = KpiInputs::METHODS[$metric->method] ?? null;
            abort_unless($kind && !$metric->retired, 422, 'Indikator ini memakai sumber realisasi lain.');
            return $inputs->import($request->user(), $period, $kind, $request->file('source'));
        }, 3);
        $message = 'Impor selesai. '.$result['saved'].' baris baru, '.$result['updated'].' saldo diperbarui, '
            .$result['repeated'].' baris sudah tercatat.';
        return $this->back($team, $month, $message);
    }

    private function combine(KpiPlan $plans, object $period, array $keys, ?string $key): array
    {
        $parts = $plans->rules($period)->where('retired', false)->whereIn('metric_key', $keys);
        if ($parts->count() !== count($keys) || in_array($key, $keys, true)
            || $parts->map(fn ($part) => KpiPlan::unitKey($part->unit))->unique()->count() !== 1
            || $parts->whereIn('method', ['combined', 'balance'])->isNotEmpty()) {
            throw ValidationException::withMessages(['components' => 'Pilih sedikitnya dua indikator dasar dengan satuan yang sama.']);
        }
        return ['method' => 'combined', 'unit' => KpiPlan::unitKey($parts->first()->unit), 'component_keys' => json_encode($keys, JSON_THROW_ON_ERROR)];
    }

    private function validateChange(KpiPlan $plans, object $period, object $metric, array $source): void
    {
        if (($source['unit'] !== $metric->unit || $source['method'] === 'combined' || TeamKpi::integerTarget((object) $source) !== TeamKpi::integerTarget($metric))
            && app(KpiTargets::class)->configured($period->team_id, $metric->metric_key)) {
            throw ValidationException::withMessages(['unit' => 'Indikator ini memiliki target terjadwal. Buat indikator baru jika satuan atau jenis angkanya berubah.']);
        }
        if (($source['unit'] !== $metric->unit || $source['method'] === 'combined')
            && DB::table('kpi_targets')->where('metric_id', $metric->id)->exists()) {
            throw ValidationException::withMessages(['unit' => 'Perubahan ini memerlukan penyesuaian target. Kosongkan target bulan ini atau terapkan pada bulan berikutnya.']);
        }
        if ($source['unit'] !== $metric->unit || in_array($source['method'], ['combined', 'balance'], true)) {
            foreach ($plans->rules($period)->where('method', 'combined')->where('retired', false) as $combined) {
                if (in_array($metric->metric_key, KpiPlan::components($combined), true)) {
                    throw ValidationException::withMessages(['unit' => 'Indikator ini dipakai oleh '.$combined->label.'. Sesuaikan komponen indikator gabungan terlebih dahulu.']);
                }
            }
        }
    }

    private function context(Request $request): array
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate(['team_id' => 'required|integer|exists:teams,id', 'month' => 'required|date_format:Y-m']);
        return [(int) $data['team_id'], $data['month']];
    }

    private function lockTeam(int $team): void
    {
        abort_unless(DB::table('teams')->where('id', $team)->lockForUpdate()->first(), 404);
    }

    private function metric(object $period, string $key): object
    {
        $metric = DB::table('kpi_metrics')->where(['period_id' => $period->id, 'metric_key' => $key])->first();
        abort_unless($metric, 404);
        return $metric;
    }

    private function back(int $team, string $month, string $message): RedirectResponse
    {
        return redirect('/panel/ringkasan?'.http_build_query(['tab' => 'pengaturan-kpi', 'team_id' => $team, 'month' => $month]))
            ->with('notice', $message);
    }
}
