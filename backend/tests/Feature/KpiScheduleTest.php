<?php

namespace Tests\Feature;

use App\Domain\{KpiYear, TeamKpi};
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class KpiScheduleTest extends TestCase
{
    use RefreshDatabase;

    private int $team;
    private User $admin;
    private User $ao;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(CarbonImmutable::parse('2027-12-20 11:00:00', 'Asia/Makassar'));
        $this->team = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->ao = User::where('username', 'petugas.kredit')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_fixed_targets_recur_with_a_one_month_exception_and_keep_earlier_months(): void
    {
        $rule = $this->official('Pencairan kredit', 'disbursement');
        $this->schedule($rule, 'fixed', ['amount' => 250000000, 'starts_on' => '2027-01'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->schedule($rule, 'fixed', [
            'amount' => 0, 'starts_on' => '2027-01', 'target_user' => User::where('username', 'kepala.kredit')->firstOrFail()->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('kpi.manage.targets', $rule->metric_key), ['team_id' => $this->team,
            'month' => '2027-06', 'targets' => [$this->ao->id => 300000000]])
            ->assertRedirect()->assertSessionHasNoErrors();

        $kpi = app(TeamKpi::class);
        $this->assertSame(250000000, $kpi->personal($this->ao, $this->team, '2027-05')['metrics'][0]['target']);
        $this->assertSame(300000000, $kpi->personal($this->ao, $this->team, '2027-06')['metrics'][0]['target']);
        $this->assertSame(250000000, $kpi->personal($this->ao, $this->team, '2027-07')['metrics'][0]['target']);

        $annual = app(KpiYear::class)->summary($this->admin, $this->team, 2027, null);
        $this->assertSame(3050000000, $annual['totals'][$rule->metric_key]['target']);
        $this->assertNull($annual['totals'][$rule->metric_key]['actual']);
        $this->get('/panel/ringkasan?tab=kpi&period_view=year&year=2027&team_id='.$this->team)
            ->assertOk()->assertSee('Rp3.050.000.000')->assertSee('Rekap Januari–Desember')->assertSee('Realisasi belum tersedia');

        $this->schedule($rule, 'fixed', ['amount' => 275000000, 'starts_on' => '2027-08', 'ends_on' => '2027-09'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(250000000, $kpi->personal($this->ao, $this->team, '2027-07')['metrics'][0]['target']);
        $this->assertSame(275000000, $kpi->personal($this->ao, $this->team, '2027-09')['metrics'][0]['target']);
        $this->assertNull($kpi->personal($this->ao, $this->team, '2027-10')['metrics'][0]['target']);
    }

    public function test_annual_only_and_even_allocations_have_separate_monthly_and_yearly_targets(): void
    {
        $rule = $this->official('Kredit cair', 'loan_count');
        $this->schedule($rule, 'annual', ['amount' => 10, 'allocation_mode' => 'none'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->schedule($rule, 'annual', [
            'amount' => 0, 'allocation_mode' => 'none', 'target_user' => User::where('username', 'kepala.kredit')->firstOrFail()->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $kpi = app(TeamKpi::class);
        $years = app(KpiYear::class);
        $this->assertNull($kpi->personal($this->ao, $this->team, '2027-01')['metrics'][0]['target']);
        $this->assertSame(10, $years->summary($this->admin, $this->team, 2027, null)['totals'][$rule->metric_key]['target']);

        $inputs = ['team_id'=>$this->team,'month'=>'2027-01','target_user'=>$this->ao->id,'target_kind'=>'annual','action'=>'save'];
        $this->postJson(route('kpi.manage.schedule', $rule->metric_key), $inputs + ['amount'=>10, 'allocation_mode'=>'custom','allocation'=>array_fill(1,12,1)])
            ->assertUnprocessable()->assertJsonValidationErrors('allocation');

        $this->schedule($rule, 'annual', ['amount' => 10, 'allocation_mode' => 'even'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $kpi->personal($this->ao, $this->team, '2027-01')['metrics'][0]['target']);
        $this->assertSame(0, $kpi->personal($this->ao, $this->team, '2027-12')['metrics'][0]['target']);
        $this->postJson(route('kpi.manage.targets', $rule->metric_key), ['team_id'=>$this->team,'month'=>'2027-01','targets'=>[$this->ao->id=>2]])
            ->assertUnprocessable()->assertJsonValidationErrors('targets');
    }

    public function test_year_uses_latest_balance_and_credit_charts_allow_other_active_indicators(): void
    {
        $credit = $this->official('Pencairan kredit', 'disbursement');
        $balance = $this->official('Baki debet', 'balance');
        $this->post(route('kpi.manage.import', $balance->metric_key), [
            'team_id'=>$this->team, 'month'=>'2027-01', 'source'=>UploadedFile::fake()->createWithContent('jan.csv',
                "tanggal,username_petugas,nominal\n2027-01-08,petugas.kredit,250000000\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('kpi.manage.import', $balance->metric_key), [
            'team_id'=>$this->team, 'month'=>'2027-02', 'source'=>UploadedFile::fake()->createWithContent('feb.csv',
                "tanggal,username_petugas,nominal\n2027-02-10,petugas.kredit,790000000\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $year = app(KpiYear::class)->summary($this->admin, $this->team, 2027, null);
        $this->assertSame(790000000, $year['totals'][$balance->metric_key]['actual']);
        $this->assertSame('2027-02-10', $year['balance_dates'][$balance->metric_key]);
        $this->get('/panel/ringkasan?'.http_build_query([
            'tab'=>'kpi','team_id'=>$this->team,'month'=>'2027-01','chart'=>$credit->id,'chart2'=>$balance->id,
        ]))->assertOk()->assertSee('Pencairan kredit · Target dan realisasi')->assertSee('Baki debet · Target dan realisasi')
            ->assertSee('Rincian per petugas')->assertSee('Realisasi belum tersedia');
    }

    public function test_new_report_indicator_can_take_a_summary_slot_or_use_the_detail_table(): void
    {
        $credit = $this->official('Pencairan kredit', 'disbursement');
        $form = DB::table('activity_types')->where(['team_id'=>$this->team, 'label'=>'Kegiatan kredit'])->value('id');
        $settings = ['team_id'=>$this->team, 'month'=>'2027-01', 'enabled'=>1, 'summary_order'=>1];
        $this->post(route('kpi.manage.save', $credit->metric_key), $settings + [
            'label'=>'Pencairan kredit', 'source_type'=>'official', 'official'=>'disbursement',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('kpi.manage.save'), $settings + [
            'label'=>'Jumlah Survei', 'source_type'=>'report', 'calculation'=>'count',
            'form_id'=>$form, 'filter'=>'jenis:Survei', 'unit'=>'survei',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kpi_metrics', ['id'=>$credit->id,'summary_order'=>0,'enabled'=>1]);
        $survey = DB::table('kpi_metrics')->where('label','Jumlah Survei')->first();
        $this->assertEquals(1, $survey->summary_order);
        $this->get('/panel/ringkasan?'.http_build_query([
            'tab'=>'kpi', 'team_id'=>$this->team, 'month'=>'2027-01', 'chart'=>$survey->id, 'chart2'=>$credit->id,
        ]))->assertOk()->assertSee('Jumlah Survei · Rincian per petugas')->assertSee('Pencairan kredit · Target dan realisasi');
    }

    private function official(string $label, string $method): object
    {
        $this->post(route('kpi.manage.save'), ['team_id'=>$this->team,'month'=>'2027-01','label'=>$label,
            'enabled'=>1,'source_type'=>'official','official'=>$method])
            ->assertRedirect()->assertSessionHasNoErrors();
        return DB::table('kpi_metrics')->where('label', $label)->first();
    }

    private function schedule(object $rule, string $kind, array $data)
    {
        return $this->post(route('kpi.manage.schedule', $rule->metric_key), $data + [
            'team_id'=>$this->team,'month'=>'2027-01','target_user'=>$this->ao->id,'target_kind'=>$kind,'action'=>'save',
        ]);
    }
}
