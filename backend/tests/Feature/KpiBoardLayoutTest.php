<?php

namespace Tests\Feature;

use App\Domain\KpiBarScale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class KpiBoardLayoutTest extends TestCase
{
    use RefreshDatabase;

    private int $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(CarbonImmutable::parse('2027-01-20 11:00:00', 'Asia/Makassar'));
        $this->team = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $this->actingAs(User::where('username', 'admin')->firstOrFail());
    }

    public function test_single_indicator_has_three_summary_tiles_and_reports_partial_target_coverage(): void
    {
        $metric = $this->indicator('Realisasi Kredit', 0);
        $creditOfficer = User::where('username', 'petugas.kredit')->firstOrFail();
        $otherOfficer = User::where('username', 'petugas.pdm')->firstOrFail();
        DB::table('assignments')->where('user_id', $otherOfficer->id)->update(['team_id' => $this->team]);
        $this->post(route('kpi.manage.targets', $metric->metric_key), [
            'team_id' => $this->team, 'month' => '2027-01', 'targets' => [$creditOfficer->id => 50000000],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $page = $this->get($this->board())->assertOk()->assertSee('data-kpi-summary="focus"', false)
            ->assertSee('Target terisi untuk 1 dari 3 petugas')->assertSee('Rp50,00 juta')->assertSee('Status petugas')
            ->assertSee('Realisasi Kredit · Rincian per petugas')->assertDontSee('name="chart2"', false);
        $this->assertSame(3, substr_count($page->getContent(), 'class="kpi-summary-tile'));
    }

    public function test_two_active_indicators_have_two_default_charts_and_can_be_reduced_to_one(): void
    {
        $first = $this->indicator('Realisasi Kredit');
        $this->indicator('Jumlah Kredit Uji', null, 'loan_count');

        $page = $this->get($this->board())->assertOk()->assertSee('data-kpi-summary="overview"', false)
            ->assertSee('Realisasi Kredit · Target dan realisasi')->assertSee('Jumlah Kredit Uji · Target dan realisasi');
        $this->assertSame(2, substr_count($page->getContent(), 'data-kpi-grouped-chart'));
        $this->assertSame(2, substr_count($page->getContent(), 'class="kpi-summary-tile'));

        $single = $this->get($this->board().'&chart='.$first->id.'&chart2=')->assertOk();
        $this->assertSame(1, substr_count($single->getContent(), 'data-kpi-grouped-chart'));
    }

    public function test_summary_limits_to_four_and_keeps_additional_indicators_in_the_picker(): void
    {
        $this->indicator('Realisasi Kredit');
        $this->indicator('Jumlah Kredit Uji', 1, 'loan_count');
        foreach (['Posisi AO Uji A', 'Posisi AO Uji B', 'Posisi AO Uji C', 'Posisi AO Uji D'] as $label) {
            $this->indicator($label, null, 'balance');
        }

        $page = $this->get($this->board())->assertOk()->assertSee('Posisi AO Uji D');
        $this->assertSame(4, substr_count($page->getContent(), 'class="kpi-summary-tile'));
    }

    public function test_axis_uses_readable_rupiah_units_and_positions_negative_values(): void
    {
        $scale = KpiBarScale::fromValues([2000000000, 1600000000], 'Rp');
        $this->assertSame('Rp miliar', $scale->unit);
        $this->assertSame(['0', '0,5', '1', '1,5', '2'], array_column($scale->ticks(), 'label'));
        $this->assertSame(80.0, $scale->position(1600000000));

        $negative = KpiBarScale::fromValues([-20000000, 80000000], 'Rp');
        $this->assertLessThan($negative->position(0), $negative->position(-20000000));
        $this->assertGreaterThan($negative->position(0), $negative->position(80000000));
        $this->assertSame('—', $negative->label(null));
    }

    private function board(): string
    {
        return '/panel/ringkasan?tab=kpi&month=2027-01&team_id='.$this->team;
    }

    private function indicator(string $label, ?int $order = null, string $method = 'disbursement'): object
    {
        $this->post(route('kpi.manage.save'), [
            'team_id'=>$this->team, 'month'=>'2027-01', 'label'=>$label, 'enabled'=>1,
            'source_type'=>'official', 'official'=>$method, 'summary_order'=>$order,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('kpi_metrics')->where('label', $label)->first();
    }
}
