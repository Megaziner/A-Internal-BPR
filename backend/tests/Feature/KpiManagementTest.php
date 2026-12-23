<?php

namespace Tests\Feature;

use App\Domain\{Access, KpiPlan, TeamKpi};
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class KpiManagementTest extends TestCase
{
    use RefreshDatabase;

    private int $credit;
    private int $pdm;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 11:00:00', 'Asia/Makassar'));
        $this->credit = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $this->pdm = (int) DB::table('teams')->where('name', 'PDM')->value('id');
        $this->admin = $this->user('admin');
        $this->actingAs($this->admin);
    }

    public function test_report_metrics_follow_the_team_and_carry_forward_without_copying_targets(): void
    {
        $form = $this->form('Kegiatan kredit');
        $reportRule = [
            'team_id' => $this->credit, 'month' => '2026-12', 'label' => 'Debitur disurvei', 'unit' => 'debitur',
            'enabled' => 1, 'source_type' => 'report', 'calculation' => 'sum',
            'form_id' => $form, 'number_key' => 'debitur', 'filter' => 'jenis:Survei',
        ];
        $this->post(route('kpi.manage.save'), $reportRule)->assertRedirect()->assertSessionHasNoErrors();
        $base = $this->rule($this->credit, '2026-12', 'Debitur disurvei');
        $officer = $this->user('petugas.kredit');
        $this->post(route('kpi.manage.targets', $base->metric_key), $reportRule + [
            'targets' => [$officer->id => 10, $this->user('kepala.kredit')->id => 0],
        ])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('kpi.manage.save'), array_replace($reportRule, ['team_id' => $this->pdm]))
            ->assertUnprocessable()->assertJsonValidationErrors('form_id');

        $this->report($officer, $form, 'Survei', 3);
        $this->report($officer, $form, 'Analisis', 7);
        $kpi = app(TeamKpi::class);
        $summary = $kpi->summary($this->admin, $this->credit, '2026-12');
        $this->assertEquals(3, $summary['totals'][$base->id]['actual']);
        $this->assertEquals(30, $summary['totals'][$base->id]['percent']);
        $this->assertEquals(3, collect($kpi->trend($this->admin, $this->credit, '2026-12', (string) $base->id, null))->last()['value']);
        $this->assertSame(1, $kpi->sources($officer, $this->credit, '2026-12', (string) $base->id, null, 1)['rows']->total());

        $jan = $kpi->summary($this->admin, $this->credit, '2027-01');
        $this->assertSame('Debitur disurvei', $jan['metrics'][0]['label']);
        $this->assertNull($jan['totals'][$base->id]['target']);
        $change = array_replace($reportRule, ['month' => '2027-01', 'label' => 'Jumlah laporan survei', 'calculation' => 'count', 'unit' => 'laporan']);
        $this->post(route('kpi.manage.save', $base->metric_key), $change)->assertRedirect()->assertSessionHasNoErrors();
        $current = $this->rule($this->credit, '2027-01', 'Jumlah laporan survei');
        $this->assertSame('sum', DB::table('kpi_metrics')->where('id', $base->id)->value('method'));
        $this->post(route('kpi.manage.state', $current->metric_key), $change + ['action' => 'archive'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEmpty($kpi->summary($this->admin, $this->credit, '2027-02')['metrics']);
        $this->assertSame('Debitur disurvei', $kpi->summary($officer, $this->credit, '2026-12')['metrics'][0]['label']);
        $this->post(route('kpi.manage.state', $current->metric_key), array_replace($change, ['month' => '2027-02', 'action' => 'restore']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('kpi_metrics', ['metric_key' => $current->metric_key, 'retired' => false, 'enabled' => false]);
    }

    public function test_imported_balance_and_disbursement_have_independent_calculations(): void
    {
        $input = ['team_id' => $this->credit, 'month' => '2026-12', 'source_type' => 'official', 'enabled' => 1];
        $this->post(route('kpi.manage.save'), $input + ['label' => 'Realisasi AO', 'official' => 'disbursement'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('kpi.manage.save'), $input + ['label' => 'Posisi AO', 'official' => 'balance'])->assertRedirect()->assertSessionHasNoErrors();
        $loan = $this->rule($this->credit, '2026-12', 'Realisasi AO');
        $balance = $this->rule($this->credit, '2026-12', 'Posisi AO');
        $this->post(route('kpi.manage.import', $loan->metric_key), $input + [
            'source' => UploadedFile::fake()->createWithContent('cair.csv', "tanggal,username_petugas,referensi,nominal\n2026-12-15,petugas.kredit,TRX-1,420000000\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('kpi.manage.import', $balance->metric_key), $input + [
            'source' => UploadedFile::fake()->createWithContent('saldo.csv', "tanggal,username_petugas,nominal\n2026-12-08,petugas.kredit,250000000\n2026-12-15,petugas.kredit,790000000\n"),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $kpi = app(TeamKpi::class);
        $summary = $kpi->summary($this->admin, $this->credit, '2026-12');
        $this->assertSame(420000000, $summary['totals'][$loan->id]['actual']);
        $this->assertSame(790000000, $summary['totals'][$balance->id]['actual']);
        $this->assertSame([250000000, 790000000], array_column($kpi->trend($this->admin, $this->credit, '2026-12', (string) $balance->id, null), 'value'));
        $source = '/panel/ringkasan?tab=kpi&team_id='.$this->credit.'&month=2026-12&metric='.$balance->id;
        $this->get($source)->assertOk()->assertSee('Sumber realisasi Posisi AO')->assertSee('Rp790.000.000');
        $this->actingAs($this->user('kepala.pdm'))->get($source)->assertNotFound();
        $this->postJson(route('kpi.manage.state', $loan->metric_key), $input + ['action' => 'archive'])->assertForbidden();
    }

    public function test_admin_selects_components_and_can_delete_an_unused_draft(): void
    {
        $context = ['team_id' => $this->pdm, 'month' => '2026-12'];
        $totalLabel = 'Total dana PDM';
        foreach (['Tabungan', 'Deposito'] as $product) {
            $this->post(route('kpi.manage.save'), $context + [
                'label' => $product, 'source_type' => 'funding', 'product' => $product, 'enabled' => 1,
            ])->assertRedirect()->assertSessionHasNoErrors();
        }
        $savings = $this->rule($this->pdm, '2026-12', 'Tabungan');
        $deposit = $this->rule($this->pdm, '2026-12', 'Deposito');
        $this->post(route('kpi.manage.save'), $context + ['label' => $totalLabel, 'enabled' => 1,
            'source_type' => 'combined', 'components' => [$savings->metric_key, $deposit->metric_key],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $officer = $this->user('petugas.pdm');
        foreach ([$savings->metric_key => 600, $deposit->metric_key => 400] as $key => $amount) {
            $this->post(route('kpi.manage.targets', $key), $context + ['targets' => [$officer->id => $amount]])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $kpi = app(TeamKpi::class);
        $this->post(route('kpi.manage.state', $savings->metric_key), $context + ['action' => 'deactivate'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $metrics = collect($kpi->personal($officer, $this->pdm, '2026-12')['metrics']);
        $this->assertFalse($metrics->contains('label', 'Tabungan'));
        $personal = $metrics->firstWhere('label', $totalLabel);
        $this->assertSame(1000, $personal['target']);
        $this->post(route('kpi.manage.save'), $context + ['label' => 'Draf', 'source_type' => 'official', 'official' => 'customers', 'enabled' => 0])
            ->assertRedirect()->assertSessionHasNoErrors();
        $draft = $this->rule($this->pdm, '2026-12', 'Draf');
        $this->post(route('kpi.manage.state', $draft->metric_key), $context + ['action' => 'archive'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('kpi_metrics', ['id' => $draft->id]);
    }

    private function rule(int $team, string $month, string $name): object
    {
        $plans = app(KpiPlan::class);
        return $plans->rules($plans->effective($team, $month))->firstWhere('label', $name);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function form(string $label): string
    {
        return DB::table('activity_types')->where('label', $label)->value('id');
    }

    private function report(User $user, string $type, string $choice, int $amount): void
    {
        $this->actingAs($user)->post('/petugas/kegiatan/kirim', [
            'type_id' => $type, 'form_version_id' => DB::table('forms')->where('type_id', $type)->value('id'),
            'client_draft_id' => (string) Str::uuid(), 'work_date' => Access::today(),
            'payload' => ['jenis' => $choice, 'debitur' => $amount, 'mulai' => '08:00', 'selesai' => '09:00',
                'nasabah_'.strtolower($choice) => 'Uji'],
            'evidence' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()])->assertOk();
        $this->actingAs($this->admin);
    }
}
