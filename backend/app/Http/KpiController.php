<?php

namespace App\Http;

use App\Domain\{Access, FundingKpi, TeamKpi};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

final class KpiController
{
    public function settings(Request $request, TeamKpi $kpi): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'team_id' => 'required|integer|exists:teams,id',
            'month' => 'required|date_format:Y-m',
            'enabled' => 'required|boolean',
            'preset' => 'nullable|in:funding,previous',
        ]);

        DB::transaction(function () use ($request, $kpi, $data) {
            $team = (int) $data['team_id'];
            DB::table('teams')->where('id', $team)->lockForUpdate()->first();
            $key = ['team_id' => $team, 'month' => $data['month'].'-01'];
            DB::table('kpi_periods')->updateOrInsert($key, ['enabled' => (bool) $data['enabled']]);
            $period = $kpi->period($team, $data['month']);

            if (($data['preset'] ?? null) === 'previous') {
                $this->copyPrevious($kpi, $period);
            }
            if (($data['preset'] ?? null) === 'funding') {
                $type = FundingKpi::activity($team, $request->user()->id);
                foreach (FundingKpi::PRODUCTS as $product) {
                    DB::table('kpi_metrics')->updateOrInsert(
                        ['period_id' => $period->id, 'label' => $product],
                        ['activity_type_id' => $type, 'method' => 'funding', 'unit' => 'Rp', 'choice_value' => $product,
                            'choice_key' => 'produk', 'number_key' => 'nominal_dana', 'enabled' => true],
                    );
                }
            }

            Access::audit($request->user(), 'Pengaturan KPI tim', $period->id);
        }, 3);

        return $this->backToSettings((int) $data['team_id'], $data['month'], 'Pengaturan KPI disimpan.');
    }

    private function copyPrevious(TeamKpi $kpi, object $period): void
    {
        if ($kpi->metrics($period->id)->exists()) {
            throw ValidationException::withMessages(['preset' => 'Penyalinan tersedia pada periode yang belum memiliki indikator.']);
        }

        $last = DB::table('kpi_periods as p')->where('p.team_id', $period->team_id)->where('p.month', '<', $period->month)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('kpi_metrics as m')->whereColumn('m.period_id', 'p.id'))
            ->orderByDesc('p.month')->value('p.id');
        if (!$last) {
            throw ValidationException::withMessages(['preset' => 'Belum ada periode sebelumnya yang memiliki indikator.']);
        }
        foreach ($kpi->metrics($last)->orderBy('id')->get() as $metric) {
            $row = (array) $metric;
            unset($row['id']);
            $row['period_id'] = $period->id;
            DB::table('kpi_metrics')->insert($row);
        }
    }

    public function createMetric(Request $request, TeamKpi $kpi, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'label' => 'required|string|max:80',
            'unit' => 'required|string|max:24',
            'activity_type_id' => 'required|ulid',
            'method' => 'required|in:count,sum',
            'number_key' => 'nullable|required_if:method,sum|string|max:40',
            'choice' => 'nullable|string|max:141',
        ]);
        if (in_array(mb_strtolower($data['label']), ['tabungan', 'deposito', 'total dpk'], true)) {
            throw ValidationException::withMessages(['label' => 'Nama ini digunakan oleh paket Funding.']);
        }

        $period = DB::transaction(function () use ($request, $kpi, $id, $data) {
            $period = DB::table('kpi_periods')->where('id', $id)->lockForUpdate()->first();
            abort_unless($period, 404);
            $form = DB::table('forms as f')->join('activity_types as t', 't.id', '=', 'f.type_id')
                ->where(['t.id' => $data['activity_type_id'], 't.team_id' => $period->team_id, 'f.state' => 'published'])
                ->orderByDesc('f.version')->first(['f.fields']);
            abort_unless($form, 404);
            $fields = array_column(json_decode($form->fields, true), null, 'key');
            $key = $data['method'] === 'sum' ? $data['number_key'] : null;
            if ($key && ($fields[$key]['type'] ?? null) !== 'number') {
                throw ValidationException::withMessages(['number_key' => 'Pilih kolom angka dari formulir ini.']);
            }
            [$choiceKey, $choiceValue] = explode(':', $data['choice'] ?? '', 2) + [null, null];
            if ($choiceKey && (($fields[$choiceKey]['type'] ?? null) !== 'choice'
                || !in_array($choiceValue, $fields[$choiceKey]['options'], true))) {
                throw ValidationException::withMessages(['choice' => 'Pilih opsi yang masih tersedia pada formulir ini.']);
            }
            if ($kpi->metrics($period->id)->where('label', $data['label'])->exists()) {
                throw ValidationException::withMessages(['label' => 'Nama indikator sudah dipakai pada periode ini.']);
            }
            $metric = DB::table('kpi_metrics')->insertGetId([
                'period_id' => $period->id, 'activity_type_id' => $data['activity_type_id'],
                'label' => $data['label'], 'unit' => $data['unit'], 'method' => $data['method'],
                'number_key' => $key, 'choice_key' => $choiceKey ?: null, 'choice_value' => $choiceValue,
            ]);
            Access::audit($request->user(), 'Tambah indikator KPI', $metric);
            return $period;
        }, 3);

        return $this->backToSettings($period->team_id, substr($period->month, 0, 7), 'Indikator KPI ditambahkan.');
    }

    public function metricState(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate(['enabled' => 'required|boolean']);
        $metric = $this->metric($id);
        DB::table('kpi_metrics')->where('id', $id)->update(['enabled' => (bool) $data['enabled']]);
        Access::audit($request->user(), 'Ubah status indikator KPI', $id);

        return $this->backToSettings($metric->team_id, substr($metric->month, 0, 7), 'Status indikator diperbarui.');
    }

    public function targets(Request $request, TeamKpi $kpi, int $id): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $metric = $this->metric($id);
        $month = substr($metric->month, 0, 7);
        $data = $request->validate([
            'targets' => 'required|array',
            'targets.*' => ['nullable', $metric->unit === 'Rp' || $metric->method === 'count' ? 'integer' : 'decimal:0,2', 'min:0', 'max:999999999999999'],
        ]);
        $people = $kpi->roster($metric->team_id, $month)->pluck('id');
        foreach (array_keys($data['targets']) as $person) {
            if (!ctype_digit((string) $person) || !$people->containsStrict((int) $person)) {
                throw ValidationException::withMessages(['targets' => 'Petugas harus ditugaskan pada tim selama periode target.']);
            }
        }

        DB::transaction(function () use ($request, $id, $data) {
            DB::table('kpi_metrics')->where('id', $id)->lockForUpdate()->first();
            foreach ($data['targets'] as $userId => $value) {
                $key = ['metric_id' => $id, 'user_id' => $userId];
                if ($value === null) {
                    DB::table('kpi_targets')->where($key)->delete();
                } else {
                    DB::table('kpi_targets')->updateOrInsert($key, ['amount' => $value]);
                }
            }
            Access::audit($request->user(), 'Simpan target KPI', $id);
        }, 3);

        return $this->backToSettings($metric->team_id, $month, 'Target disimpan.');
    }

    private function metric(int $id): object
    {
        $metric = DB::table('kpi_metrics as m')->join('kpi_periods as p', 'm.period_id', '=', 'p.id')
            ->where('m.id', $id)->first(['m.*', 'p.team_id', 'p.month']);
        abort_unless($metric, 404);

        return $metric;
    }

    private function backToSettings(int $team, string $month, string $notice): RedirectResponse
    {
        return redirect('/panel/ringkasan?'.http_build_query(['tab' => 'pengaturan-kpi', 'team_id' => $team, 'month' => $month]))
            ->with('notice', $notice);
    }
}
