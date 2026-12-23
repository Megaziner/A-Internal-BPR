<?php

namespace Tests\Feature;

use App\Domain\{Access, FundingKpi, Reports, TeamKpi};
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TeamKpiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
    }

    public function test_funding_auto_totals_are_scoped_and_only_count_new_money_once(): void
    {
        $admin = $this->user('admin');
        $officer = $this->user('petugas.pdm');
        $team = (int) DB::table('teams')->where('name', 'PDM')->value('id');
        $page = '/panel/ringkasan?tab=kpi&month=2026-12&team_id='.$team;
        $settings = '/panel/ringkasan?tab=pengaturan-kpi&team_id='.$team.'&month=2026-12';

        $this->actingAs($admin, 'web')->get($page)->assertOk()->assertSee('KPI belum aktif');
        $this->get($settings)->assertOk()->assertSee('Tambah indikator')->assertDontSee('Tambahkan paket Funding');
        $this->post('/operasi/kpi/pengaturan', ['team_id' => $team, 'month' => '2026-12', 'enabled' => '1', 'preset' => 'funding'])
            ->assertRedirect($settings);
        $this->get($settings)->assertOk()->assertSee('Indikator dan target')->assertSee('Dana Masuk Funding (KPI)');
        $period = app(TeamKpi::class)->period($team, '2026-12');
        $metrics = app(TeamKpi::class)->metrics($period->id)->pluck('id', 'label');
        foreach (['Tabungan' => 60000000, 'Deposito' => 40000000] as $label => $amount) {
            $this->post('/operasi/kpi/indikator/'.$metrics[$label].'/target', ['targets' => [
                $officer->id => $amount, $this->user('kepala.pdm')->id => 0,
            ]])
                ->assertRedirect($settings);
        }
        $this->postJson('/operasi/kpi/indikator/'.$metrics['Tabungan'].'/target',
            ['targets' => [$this->user('petugas.pkb')->id => 1000]])->assertUnprocessable();

        $type = DB::table('activity_types')->where(['label' => 'Dana Masuk Funding (KPI)', 'team_id' => $team])->value('id');
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $headers = ['Authorization' => 'Bearer '.$officer->createToken('Uji KPI', ['mobile'])->plainTextToken];
        $this->getJson('/api/v1/activity-types/'.$type.'/form', $headers)->assertOk()->assertJsonPath('fields.2.key', 'produk');
        $one = $this->draft($type, ['produk' => 'Tabungan', 'sumber_dana' => FundingKpi::NEW_FUNDS, 'nominal_dana' => 20000000]);
        $retry = $headers + ['Idempotency-Key' => (string) Str::uuid()];
        $id = $this->postJson('/api/v1/reports', $one, $retry)->assertOk()->assertJsonPath('status', Reports::RECORDED)->json('id');
        $this->postJson('/api/v1/reports', $one, $retry)->assertOk()->assertJsonPath('id', $id);

        foreach ([
            ['Tabungan', FundingKpi::NEW_FUNDS, 30000000, '2026-12-16'],
            ['Deposito', FundingKpi::TOP_UP, 25000000, '2026-12-16'],
            ['Deposito', FundingKpi::INTERNAL, 10000000, '2026-12-16'],
            ['Deposito', FundingKpi::ROLLOVER, null, '2026-12-16'],
            ['Tabungan', FundingKpi::NEW_FUNDS, 5000000, '2026-11-30'],
        ] as [$product, $source, $amount, $date]) {
            $draft = $this->draft($type, ['produk' => $product, 'sumber_dana' => $source, 'nominal_dana' => $amount]);
            $this->postJson('/api/v1/reports', array_replace($draft, ['work_date' => $date]),
                $headers + ['Idempotency-Key' => (string) Str::uuid()])->assertOk();
        }

        $bad = $this->draft($type, ['produk' => 'Tabungan', 'sumber_dana' => FundingKpi::TOP_UP, 'nominal_dana' => 10000000]);
        $this->postJson('/api/v1/reports', $bad, $headers + ['Idempotency-Key' => (string) Str::uuid()])
            ->assertUnprocessable()->assertJsonValidationErrors('produk');
        $this->assertDatabaseCount('reports', 6);
        $this->getJson('/api/v1/home', $headers)->assertOk()
            ->assertJsonPath('kpi.month', '2026-12')->assertJsonPath('kpi.metrics.0.actual', 50000000)
            ->assertJsonPath('kpi.metrics.1.actual', 25000000)->assertJsonPath('kpi.metrics.2.label', 'Total DPK')
            ->assertJsonPath('kpi.metrics.2.target', 100000000)->assertJsonPath('kpi.metrics.2.actual', 75000000)
            ->assertJsonPath('kpi.metrics.2.gap', -25000000)->assertJsonPath('kpi.metrics.2.percent', 75)
            ->assertJsonMissingPath('kpi.ranking');

        DB::table('reports')->where('id', $id)->update(['status' => Reports::REVISION_REQUIRED]);
        $correction = $one + ['version' => 1];
        $correction['payload']['nominal_dana'] = 15000000;
        $this->postJson('/api/v1/reports/'.$id.'/revisions', $correction, $headers + ['Idempotency-Key' => (string) Str::uuid()])
            ->assertOk()->assertJsonPath('version', 2);
        $this->getJson('/api/v1/home', $headers)->assertOk()->assertJsonPath('kpi.metrics.2.actual', 70000000);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->user('kepala.pdm'), 'web')->get($page)
            ->assertOk()->assertSee('Rp70.000.000')->assertSee('70,00%')->assertSee('Peringkat Marketing Funding');
        $this->postJson('/operasi/kpi/pengaturan', ['team_id' => $team, 'month' => '2026-12', 'enabled' => '0'])
            ->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('kepala.kredit'), 'web')->get($page)->assertNotFound();
    }

    public function test_custom_indicators_and_monthly_copy_have_separate_targets(): void
    {
        $admin = $this->user('admin');
        $officer = $this->user('petugas.kredit');
        $team = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $type = DB::table('activity_types')->where('label', 'Kegiatan kredit')->value('id');
        $this->actingAs($admin, 'web')->post('/operasi/kpi/pengaturan',
            ['team_id' => $team, 'month' => '2026-12', 'enabled' => '1'])->assertRedirect();

        $service = app(TeamKpi::class);
        $period = $service->period($team, '2026-12');
        $url = '/operasi/kpi/periode/'.$period->id.'/indikator';
        $base = ['activity_type_id' => $type, 'choice' => 'jenis:Survei'];
        $this->post($url, $base + ['label' => 'Survei selesai', 'unit' => 'kegiatan', 'method' => 'count'])->assertRedirect();
        $this->post($url, $base + ['label' => 'Debitur disurvei', 'unit' => 'debitur', 'method' => 'sum', 'number_key' => 'debitur'])
            ->assertRedirect();
        $this->postJson($url, $base + ['label' => 'Sumber salah', 'unit' => 'debitur', 'method' => 'sum', 'number_key' => 'jenis'])
            ->assertUnprocessable()->assertJsonValidationErrors('number_key');

        $metrics = $service->metrics($period->id)->pluck('id', 'label');
        $id = $metrics['Survei selesai'];
        $this->post('/operasi/kpi/indikator/'.$id.'/target', ['targets' => [
            $officer->id => 2, $this->user('kepala.kredit')->id => 0,
        ]])->assertRedirect();
        foreach (['Survei' => 4, 'Prospek' => 7] as $kind => $debtors) {
            $draft = $this->draft($type, ['jenis' => $kind, 'debitur' => $debtors, 'nasabah_'.strtolower($kind) => 'Contoh']);
            app(Reports::class)->submit($officer, $draft, \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'), (string) Str::uuid());
        }
        $scores = $service->summary($admin, $team, '2026-12')['totals'];
        $this->assertEquals(1, $scores[$id]['actual']);
        $this->assertEquals(50, $scores[$id]['percent']);
        $this->assertEquals(4, $scores[$metrics['Debitur disurvei']]['actual']);
        $this->assertNull($scores[$metrics['Debitur disurvei']]['percent']);

        $this->post('/operasi/kpi/indikator/'.$id.'/status', ['enabled' => '0'])->assertRedirect();
        $this->assertArrayNotHasKey($id, $service->summary($admin, $team, '2026-12')['totals']);
        $this->post('/operasi/kpi/pengaturan', ['team_id' => $team, 'month' => '2027-01', 'enabled' => '1', 'preset' => 'previous'])
            ->assertRedirect();
        $next = $service->period($team, '2027-01');
        $this->assertEquals(2, $service->metrics($next->id)->count());
        $this->assertDatabaseCount('kpi_targets', 2);
        $this->post('/operasi/kpi/pengaturan', ['team_id' => $team, 'month' => '2027-01', 'enabled' => '0'])->assertRedirect();
        $this->assertFalse($service->summary($admin, $team, '2027-01')['active']);
        $this->assertTrue($service->summary($admin, $team, '2026-12')['active']);
    }

    public function test_team_percent_uses_weighted_totals_and_ranking_breaks_ties_by_amount(): void
    {
        $admin = $this->user('admin');
        $officer = $this->user('petugas.pdm');
        $other = $this->user('petugas.pkb');
        $team = Access::team($officer, Access::today());
        DB::table('assignments')->where('user_id', $other->id)->update(['team_id' => $team]);
        $this->actingAs($admin, 'web')->post('/operasi/kpi/pengaturan', [
            'team_id' => $team, 'month' => '2026-12', 'enabled' => '1', 'preset' => 'funding',
        ])->assertRedirect();
        $service = app(TeamKpi::class);
        $period = $service->period($team, '2026-12');
        $rules = $service->metrics($period->id)->get()->keyBy('label');
        $type = $rules['Tabungan']->activity_type_id;
        foreach (['Tabungan', 'Deposito'] as $product) {
            $this->post('/operasi/kpi/indikator/'.$rules[$product]->id.'/target', [
                'targets' => [$officer->id => 100, $other->id => 150, $this->user('kepala.pdm')->id => 0],
            ])->assertRedirect();
            foreach ([[$officer, 50], [$other, 120]] as [$person, $amount]) {
                app(Reports::class)->submit($person, $this->draft($type, [
                    'produk' => $product, 'sumber_dana' => FundingKpi::NEW_FUNDS, 'nominal_dana' => $amount,
                ]), null, (string) Str::uuid());
            }
        }
        $summary = $service->summary($admin, $team, '2026-12');
        $this->assertSame(500, $summary['totals']['dpk']['target']);
        $this->assertSame(340, $summary['totals']['dpk']['actual']);
        $this->assertEquals(68, $summary['totals']['dpk']['percent']);
        $this->assertSame($other->id, $summary['ranking'][0]['id']);

        foreach (['Tabungan', 'Deposito'] as $product) {
            $this->post('/operasi/kpi/indikator/'.$rules[$product]->id.'/target', [
                'targets' => [$other->id => 240],
            ])->assertRedirect();
        }
        $ranking = $service->summary($admin, $team, '2026-12')['ranking'];
        $this->assertEquals(50, $ranking[0]['percent']);
        $this->assertEquals(50, $ranking[1]['percent']);
        $this->assertSame($other->id, $ranking[0]['id']);
        $this->assertSame(100, $service->personal($officer, $team, '2026-12')['metrics'][2]['actual']);

        $this->post('/operasi/kpi/indikator/'.$rules['Deposito']->id.'/status', ['enabled' => '0'])->assertRedirect();
        $this->assertSame(['Tabungan'], array_column($service->summary($admin, $team, '2026-12')['metrics'], 'label'));
    }

    public function test_team_head_keeps_own_kpi_on_promotion_and_can_work_across_assigned_teams(): void
    {
        $admin = $this->user('admin');
        $person = $this->user('petugas.pdm');
        $other = $this->user('kepala.pdm');
        $teams = DB::table('teams')->pluck('id', 'name');
        $pdm = (int) $teams['PDM'];
        $credit = (int) $teams['Kredit'];
        $kpi = app(TeamKpi::class);
        $this->actingAs($admin, 'web')->post('/operasi/kpi/pengaturan', [
            'team_id' => $pdm, 'month' => '2026-12', 'enabled' => 1, 'preset' => 'funding',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $funding = $kpi->metrics($kpi->period($pdm, '2026-12')->id)->where('label', 'Tabungan')->first();
        $this->post('/operasi/kpi/indikator/'.$funding->id.'/target', [
            'targets' => [$person->id => 100],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $reports = app(Reports::class);
        $fundingDraft = fn (int $amount) => $this->draft($funding->activity_type_id, [
            'produk' => 'Tabungan', 'sumber_dana' => FundingKpi::NEW_FUNDS, 'nominal_dana' => $amount,
        ]);
        $before = $reports->submit($person, array_replace($fundingDraft(20), ['work_date' => '2026-12-15']),
            null, (string) Str::uuid())['id'];

        $this->post('/operasi/akun', [
            'id' => $person->id, 'name' => $person->name, 'username' => $person->username, 'email' => $person->email,
            'active' => 1, 'role' => 'kepala', 'teams' => [$pdm, $credit],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $person = $person->fresh();
        $this->assertTrue($person->hasRole('kepala'));
        $this->assertSame(1, $kpi->roster($pdm, '2026-12', $person->id)->count());
        $this->assertSame(1, $kpi->yearRoster($pdm, 2026, $person->id)->count());
        $this->assertSame(100, $kpi->personal($person, $pdm, '2026-12')['metrics'][0]['target']);

        $this->post('/operasi/kpi/indikator/'.$funding->id.'/target', [
            'targets' => [$person->id => 150, $other->id => 120],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $after = $reports->submit($person, $fundingDraft(30), null, (string) Str::uuid())['id'];
        $otherReport = $reports->submit($other, $fundingDraft(70), null, (string) Str::uuid())['id'];
        $summary = $kpi->summary($admin, $pdm, '2026-12');
        $this->assertSame(120, $summary['totals'][$funding->id]['actual']);

        $type = DB::table('activity_types')->where(['team_id' => $credit, 'label' => 'Kegiatan kredit'])->value('id');
        $this->post('/operasi/kpi/pengaturan', [
            'team_id' => $credit, 'month' => '2026-12', 'enabled' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $creditPeriod = $kpi->period($credit, '2026-12');
        $this->post('/operasi/kpi/periode/'.$creditPeriod->id.'/indikator', [
            'label' => 'Debitur diprospek', 'unit' => 'debitur', 'method' => 'sum',
            'activity_type_id' => $type, 'number_key' => 'debitur', 'choice' => 'jenis:Prospek',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $debtors = $kpi->metrics($creditPeriod->id)->where('label', 'Debitur diprospek')->first();
        $this->post('/operasi/kpi/indikator/'.$debtors->id.'/target', [
            'targets' => [$person->id => 10],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $reports->submit($person, $this->draft($type, [
            'jenis' => 'Prospek', 'debitur' => 3, 'nasabah_prospek' => 'Contoh',
        ]), \Illuminate\Http\UploadedFile::fake()->image('prospek.jpg'), (string) Str::uuid());

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $headers = ['Authorization' => 'Bearer '.$person->createToken('Uji Kepala Tim', ['mobile'])->plainTextToken];
        $home = $this->getJson('/api/v1/home', $headers)->assertOk()->json('kpi');
        $personal = collect($home['metrics'])->keyBy('id');
        $this->assertSame([150, 50, $pdm], [
            $personal[$funding->id]['target'], $personal[$funding->id]['actual'], $personal[$funding->id]['team_id'],
        ]);
        $this->assertSame([10, 3, $credit], [
            $personal[$debtors->id]['target'], $personal[$debtors->id]['actual'], $personal[$debtors->id]['team_id'],
        ]);
        $this->assertSame('PDM · Tabungan', $personal[$funding->id]['label']);

        $this->app['auth']->forgetGuards();
        $this->actingAs($person, 'officer')->getJson('/petugas/data/hari')->assertOk()->assertJsonPath('kpi', $home);
        $this->get('/petugas/kpi/'.$funding->id.'?team_id='.$pdm.'&officer='.$other->id)->assertOk()
            ->assertSee(route('petugas.report', $before), false)
            ->assertSee(route('petugas.report', $after), false)
            ->assertDontSee(route('petugas.report', $otherReport), false);
        $this->get('/petugas/kpi/'.$funding->id.'?team_id='.$teams['PKB'])->assertForbidden();
    }

    private function user(string $name): User
    {
        return User::where('username', $name)->firstOrFail();
    }

    private function draft(string $type, array $payload): array
    {
        return [
            'type_id' => $type,
            'form_version_id' => DB::table('forms')->where('type_id', $type)->where('state', 'published')->value('id'),
            'work_date' => Access::today(),
            'client_draft_id' => (string) Str::uuid(),
            'payload' => ['mulai' => '08:00', 'selesai' => '08:30'] + $payload,
        ];
    }
}
