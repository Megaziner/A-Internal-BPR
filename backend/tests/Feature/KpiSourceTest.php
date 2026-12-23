<?php

namespace Tests\Feature;

use App\Domain\TeamKpi;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

final class KpiSourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2026-12-16 11:00:00', 'Asia/Makassar'));
    }

    public function test_credit_import_is_idempotent_and_baki_debet_uses_the_latest_snapshot(): void
    {
        $admin = $this->user('admin');
        $team = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $this->actingAs($admin)->post('/operasi/kpi/pengaturan', [
            'team_id' => $team, 'month' => '2026-12', 'enabled' => 1, 'preset' => 'credit',
        ])->assertRedirect();
        $kpi = app(TeamKpi::class);
        $period = $kpi->period($team, '2026-12');
        $metric = $kpi->metrics($period->id)->where('method', 'disbursement')->first();
        $officer = $this->user('petugas.kredit');
        $this->post('/operasi/kpi/indikator/'.$metric->id.'/target', [
            'targets' => [$officer->id => 525000000, $this->user('kepala.kredit')->id => 0],
        ])->assertRedirect();

        $loan = "tanggal;username_petugas;referensi;nominal\n2026-12-10;petugas.kredit;CAR-1;420000000\n";
        $import = '/operasi/kpi/periode/'.$period->id.'/impor';
        foreach (range(1, 2) as $_) {
            $this->post($import, ['kind' => 'loan', 'source' => UploadedFile::fake()->createWithContent('loan.csv', $loan)])
                ->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->post($import, ['kind' => 'loan', 'source' => UploadedFile::fake()->createWithContent('loan.csv',
            "tanggal;username_petugas;referensi;nominal\n2026-12-11;petugas.kredit;CAR-2;1000000\n2026-12-12;petugas.kredit;CAR-1;12000000\n")],
            ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertDatabaseCount('kpi_source_rows', 1);

        $this->post($import, [
            'kind' => 'balance',
            'source' => $this->xlsx([
                ['tanggal', 'username_petugas', 'nominal'],
                ['2026-12-10', 'petugas.kredit', 700000000],
                ['2026-12-15', 'petugas.kredit', 790000000],
            ]),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('kpi_source_rows', 3);
        $result = $kpi->summary($admin, $team, '2026-12');
        $this->assertSame(420000000, $result['totals'][$metric->id]['actual']);
        $this->assertEquals(80, $result['totals'][$metric->id]['percent']);
        $this->assertSame(['date' => '2026-12-15', 'amounts' => [$officer->id => 790000000]], $result['balance']);

        $page = '/panel/ringkasan?tab=kpi&team_id='.$team.'&month=2026-12&metric='.$metric->id;
        $this->get($page)->assertOk()->assertSee('CAR-1')->assertSee('Rp420.000.000')->assertSee('Rp790.000.000');
        $this->actingAs($this->user('kepala.pdm'))->get($page)->assertNotFound();
    }

    public function test_unique_customers_and_private_personal_sources(): void
    {
        $admin = $this->user('admin');
        $team = (int) DB::table('teams')->where('name', 'PDM')->value('id');
        $this->actingAs($admin)->post('/operasi/kpi/pengaturan', [
            'team_id' => $team, 'month' => '2026-12', 'enabled' => 1, 'preset' => 'pdm',
        ])->assertRedirect();
        $kpi = app(TeamKpi::class);
        $period = $kpi->period($team, '2026-12');
        $metric = $kpi->metrics($period->id)->where('method', 'customers')->first();
        $data = "tanggal,username_petugas,referensi\n2026-12-11,petugas.pdm,NSB-01\n2026-12-11,petugas.pdm,nsb-01\n"
            ."2026-12-11,kepala.pdm,NSB-02\n";
        $this->post('/operasi/kpi/periode/'.$period->id.'/impor', [
            'kind' => 'customer', 'source' => UploadedFile::fake()->createWithContent('nasabah.csv', $data),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('kpi_source_rows', 2);
        $this->assertSame(2, $kpi->summary($admin, $team, '2026-12')['totals'][$metric->id]['actual']);
        $this->actingAs($this->user('petugas.pdm'))->get('/petugas/kpi/'.$metric->id)->assertOk()
            ->assertSee('NSB-01')->assertDontSee('NSB-02');
        $this->actingAs($this->user('kepala.pdm'))->get('/petugas/kpi/'.$metric->id)->assertOk()
            ->assertSee('NSB-02')->assertDontSee('NSB-01');
        $this->actingAs($this->user('petugas.kredit'))->get('/petugas/kpi/'.$metric->id)->assertNotFound();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function xlsx(array $rows): UploadedFile
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->fromArray($rows);
        $temp = tempnam(sys_get_temp_dir(), 'bpr-source-');
        try {
            (new Xlsx($book))->save($temp);
            return UploadedFile::fake()->createWithContent('balance.xlsx', file_get_contents($temp));
        } finally {
            $book->disconnectWorksheets();
            unlink($temp);
        }
    }
}
