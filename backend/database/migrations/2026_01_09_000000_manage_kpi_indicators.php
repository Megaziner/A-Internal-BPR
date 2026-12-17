<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_periods', function (Blueprint $table) {
            $table->boolean('managed')->default(false);
        });
        Schema::table('kpi_metrics', function (Blueprint $table) {
            $table->ulid('metric_key')->nullable();
            $table->boolean('retired')->default(false);
            $table->text('component_keys')->nullable();
            $table->unique(['period_id', 'metric_key']);
        });

        $keys = [];
        foreach (DB::table('kpi_metrics as m')->join('kpi_periods as p', 'p.id', '=', 'm.period_id')
            ->orderBy('p.month')->orderBy('m.id')->get(['m.id', 'm.label', 'm.period_id', 'p.team_id']) as $metric) {
            $label = mb_strtolower(trim($metric->label));
            $key = $keys[$metric->team_id][$label] ??= (string) Str::ulid();
            if (DB::table('kpi_metrics')->where(['period_id' => $metric->period_id, 'metric_key' => $key])->exists()) {
                $key = (string) Str::ulid();
            }
            DB::table('kpi_metrics')->where('id', $metric->id)->update(['metric_key' => $key]);
        }

        foreach (DB::table('kpi_periods')->orderBy('month')->get() as $period) {
            $all = DB::table('kpi_metrics')->where('period_id', $period->id)->orderBy('id')->get();
            $active = $all->where('enabled', true);
            $names = $all->pluck('label')->map(fn ($label) => mb_strtolower(trim($label)));
            $parts = $active->where('method', 'funding')->pluck('metric_key', 'choice_value');
            if ($parts->has(['Tabungan', 'Deposito']) && !$names->contains('total dpk')) {
                DB::table('kpi_metrics')->insert([
                    'period_id' => $period->id, 'metric_key' => $keys[$period->team_id]['total dpk'] ??= (string) Str::ulid(),
                    'label' => 'Total DPK', 'unit' => 'Rp', 'method' => 'combined',
                    'component_keys' => json_encode([$parts['Tabungan'], $parts['Deposito']], JSON_THROW_ON_ERROR),
                ]);
            }
            if ($active->contains('method', 'disbursement')) {
                $label = 'Baki debet';
                for ($suffix = 1; $names->contains(mb_strtolower($label)); $suffix++) {
                    $label = 'Baki debet (rekap '.$suffix.')';
                }
                DB::table('kpi_metrics')->insert([
                    'period_id' => $period->id, 'metric_key' => $keys[$period->team_id][mb_strtolower($label)] ??= (string) Str::ulid(),
                    'label' => $label, 'unit' => 'Rp', 'method' => 'balance',
                ]);
            }
        }
        DB::table('kpi_periods')->update(['managed' => true]);
    }

    public function down(): void
    {
        throw new RuntimeException('Pulihkan cadangan pra-patch untuk mengembalikan definisi dan status KPI.');
    }
};
