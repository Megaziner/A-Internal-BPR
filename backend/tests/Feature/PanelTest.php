<?php
namespace Tests\Feature;
use App\Domain\{Access,Attendance,BreakEvidence};
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Support\Str;
use Tests\TestCase;
class PanelTest extends TestCase {
    use RefreshDatabase;
    protected function setUp():void {parent::setUp();$this->seed();$this->withoutVite();}
    public function test_web_pages_for_each_role():void {
        foreach(['admin'=>['ringkasan','istirahat','kegiatan','atk','akun','tim','jenis','formulir','pengaturan'],'kepala.kredit'=>['ringkasan','istirahat','kegiatan','atk'],'manajemen'=>['ringkasan','atk']] as $username=>$tabs){
            $u=User::where('username',$username)->firstOrFail();
            foreach($tabs as $tab){
                $this->actingAs($u)->get('/panel/ringkasan?tab='.$tab)->assertOk()->assertSee('Bank Kotabaru');
            }
        }
        $this->actingAs(User::where('username','petugas.kredit')->firstOrFail())->get('/panel/ringkasan')->assertForbidden();
    }
    public function test_administrator_can_create_team_that_appears_in_accounts():void {
        $admin=User::where('username','admin')->firstOrFail();
        $lead=User::where('username','kepala.kredit')->firstOrFail();
        $this->actingAs($lead)->get('/panel/ringkasan?tab=akun')->assertNotFound();
        $this->postJson('/operasi/tim',['name'=>'Layanan Digital'])->assertForbidden();
        $this->actingAs($admin)->post('/operasi/tim',['name'=>'Layanan Digital'])->assertRedirect('/panel/ringkasan?tab=tim');
        $this->assertDatabaseHas('teams',['name'=>'Layanan Digital']);
        $this->get('/panel/ringkasan?tab=akun')->assertOk()->assertSee('Layanan Digital');
        $this->postJson('/operasi/tim',['name'=>'Layanan Digital'])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_admin_can_reset_password_and_revoke_only_the_selected_users_tokens():void {
        $admin=User::where('username','admin')->firstOrFail();
        $officer=User::where('username','petugas.kredit')->firstOrFail();
        $other=User::where('username','petugas.pkb')->firstOrFail();
        $officer->createToken('perangkat-uji');
        $other->createToken('perangkat-lain');
        $route='/operasi/akun/'.$officer->id.'/password';
        $password='PasswordUji-2026-ok';
        $this->actingAs($admin)->postJson($route, ['password'=>$password,'password_confirmation'=>'BedaPassword-Uji'])->assertUnprocessable();
        $this->post($route, ['password'=>$password,'password_confirmation'=>$password])->assertRedirect('/panel/ringkasan?tab=akun');
        $this->assertTrue(password_verify($password,$officer->fresh()->password));
        $this->assertSame(0,$officer->tokens()->count());
        $this->assertSame(1,$other->tokens()->count());
    }

    public function test_old_corrections_are_hidden_and_cannot_be_decided(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $id = Access::id();
        DB::table('corrections')->insert([
            'id' => $id, 'user_id' => $admin->id, 'team_id' => null, 'work_date' => Access::today(),
            'proposed_at' => now('UTC'), 'action' => 'break_start',
            'reason' => 'Alasan lama yang tidak tampil', 'status' => 'Dikirim', 'created_at' => now('UTC'),
        ]);

        $this->actingAs($admin)->get('/panel/ringkasan?tab=istirahat')->assertOk()
            ->assertDontSee('Koreksi istirahat')
            ->assertDontSee('Alasan lama yang tidak tampil');
        $this->postJson('/operasi/koreksi/'.$id, ['decision' => 'approve'])->assertNotFound();
        $this->assertDatabaseHas('corrections', ['id' => $id, 'status' => 'Dikirim']);
    }

    public function test_activity_reports_default_to_last_seven_days_unless_dates_are_selected(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-22T16:30:00Z'));
        $this->actingAs(User::where('username', 'admin')->firstOrFail());

        $type = DB::table('activity_types')->first();
        DB::table('reports')->insert([
            'id' => Access::id(),
            'user_id' => User::where('username', 'petugas.kredit')->firstOrFail()->id,
            'team_id' => $type->team_id,
            'type_id' => $type->id,
            'work_date' => '2026-12-22',
            'client_draft_id' => (string) Str::uuid(),
            'version' => 1,
            'status' => 'Tercatat',
        ]);

        $activityUrl = '/panel/ringkasan?tab=kegiatan';
        $this->get($activityUrl)->assertOk()->assertSee('1 laporan · 2026-12-17 – 2026-12-23 WITA');

        foreach (['kpi', 'atk', 'akun'] as $source) {
            $page = $this->get('/panel/ringkasan?tab='.$source)->assertOk();
            $this->assertSame(1, preg_match('~href="([^"]*/panel/ringkasan\?tab=kegiatan(?:&amp;[^"]*)?)"~', $page->getContent(), $link));
            $this->get(html_entity_decode($link[1]))->assertOk()
                ->assertSee('1 laporan · 2026-12-17 – 2026-12-23 WITA');
        }

        $dates = '&from=2026-12-23&to=2026-12-23';
        $this->get('/panel/ringkasan?tab=ringkasan'.$dates)->assertOk()
            ->assertSee(htmlspecialchars($activityUrl.$dates), false);
        $this->get($activityUrl.$dates)->assertOk()->assertSee('0 laporan · 2026-12-23 WITA');
    }

    public function test_break_recap_shows_the_last_seven_days_or_selected_dates(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-01T16:30:00Z'));
        $this->actingAs(User::where('username', 'admin')->firstOrFail());
        $url = '/panel/ringkasan?tab=istirahat';
        $this->get($url)->assertOk()
            ->assertSee('aria-label="Navigasi dashboard"', false)
            ->assertSee('class="topbar"', false)
            ->assertSee('Manajemen Akun')
            ->assertSee('Pengaturan KPI')
            ->assertSee('name="from" class="control" type="date" value="2026-11-26"', false)
            ->assertSee('name="to" class="control" type="date" value="2026-12-02"', false);
        $this->get($url.'&from=2026-11-28&to=2026-11-30&weekdays=1')->assertOk()
            ->assertSee('name="from" class="control" type="date" value="2026-11-28"', false)
            ->assertSee('name="to" class="control" type="date" value="2026-11-30"', false)
            ->assertSee('Tidak ada sesi pada filter ini');
    }

    public function test_break_recap_keeps_every_session_for_the_same_officer_and_date(): void
    {
        config(['monitoring.face.required'=>false]);
        $officer = User::where('username', 'petugas.kredit')->firstOrFail();
        $lead = User::where('username', 'kepala.kredit')->firstOrFail();
        $attendance = app(Attendance::class);
        $start = \Carbon\CarbonImmutable::parse('2026-12-02 12:00:00', 'Asia/Makassar');
        $this->travelTo($start->subDay()->setTime(11, 0));
        $time = now('UTC')->toIso8601String();
        $older = $attendance->record($officer, [
            'action'=>'break_start', 'work_date'=>Access::today(), 'attendance_version'=>0,
            'capture'=>['source'=>'camera', 'captured_at'=>$time, 'fix_at'=>$time,
                'lat'=>-3.29, 'lon'=>116.17, 'accuracy'=>14],
        ], (string) Str::uuid(), \Illuminate\Http\UploadedFile::fake()->image('istirahat.jpg', 30, 20));
        $events = [];
        foreach (['break_start', 'break_end'] as $version => $action) {
            $this->travelTo($start->addMinutes($version * 10));
            $time = now('UTC')->toIso8601String();
            $result = $attendance->record($officer, [
                'action'=>$action, 'work_date'=>Access::today(), 'attendance_version'=>$version,
                'capture'=>['source'=>'camera', 'captured_at'=>$time, 'fix_at'=>$time,
                    'lat'=>-3.29, 'lon'=>116.17, 'accuracy'=>14],
            ], (string) Str::uuid(), \Illuminate\Http\UploadedFile::fake()->image('istirahat.jpg', 20+$version, 20));
            $events[$version] = $result['events'][$version]['id'];
        }

        // Sesi kedua ini mewakili catatan sebelum batas harian diberlakukan.
        $legacyTime = $start->addMinutes(20)->utc();
        $session = DB::table('sessions_work')->where(['user_id' => $officer->id, 'work_date' => Access::today()])->first();
        $events[2] = Access::id();
        DB::table('events')->insert([
            'id' => $events[2], 'session_id' => $session->id, 'sequence' => 3, 'action' => 'break_start',
            'recorded_at' => $legacyTime, 'effective_at' => $legacyTime, 'original_at' => $legacyTime,
        ]);
        DB::table('attendance_breaks')->insert([
            'id' => $events[2], 'session_id' => $session->id, 'started_at' => $legacyTime,
        ]);
        DB::table('sessions_work')->where('id', $session->id)
            ->update(['active_break_id' => $events[2], 'version' => 3, 'state' => 'Istirahat']);
        $capture = [
            'source' => 'camera', 'captured_at' => $legacyTime->toIso8601String(),
            'fix_at' => $legacyTime->toIso8601String(), 'lat' => -3.29, 'lon' => 116.17, 'accuracy' => 14,
        ];
        BreakEvidence::store($officer, $events[2], BreakEvidence::prepare(
            $capture, \Illuminate\Http\UploadedFile::fake()->image('istirahat-lama.jpg', 22, 20)
        ));

        $this->actingAs($lead)->get('/panel/ringkasan?tab=istirahat&from=2026-11-30&to=2026-12-02')
            ->assertOk()->assertSee('2 rekap harian')->assertSee('Lihat sesi')->assertSee('Lihat Foto')
            ->assertSeeInOrder(['id="bpr-break-2026-12-02"', 'data-break-session="'.$events[0].'"',
                '12:00:00', '12:10:00', '00:10:00', 'data-break-session="'.$events[2].'"', '12:20:00',
                'id="bpr-break-2026-12-01"', 'data-break-session="'.$older['events'][0]['id'].'"', '11:00:00'], false)
            ->assertDontSee('id="bpr-break-2026-11-30"', false)
            ->assertSee('break_session='.$events[0], false)->assertSee('break_session='.$events[2], false);

        $export = $this->get('/operasi/rekap/istirahat?from=2026-11-30&to=2026-12-02')->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'bpr-rekap-');
        try {
            file_put_contents($file, $export->streamedContent());
            $book = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx())->load($file);
            $this->assertSame(['Rekap Harian', 'Detail Sesi'], $book->getSheetNames());
            $sheet = $book->getSheet(0);
            $sessions = $book->getSheet(1);
            $this->assertSame('A12', $sheet->getFreezePane());
            $this->assertSame('A12', $sessions->getFreezePane());
            $this->assertSame('B11:H13', $sheet->getTableByName('RekapHarian')->getRange());
            $this->assertSame('B11:I14', $sessions->getTableByName('DetailSesi')->getRange());
            $this->assertSame('30/11/2026', $sheet->getCell('C5')->getFormattedValue());
            $this->assertSame('02/12/2026', $sheet->getCell('E5')->getFormattedValue());
            $this->assertSame('02/12/2026', $sheet->getCell('B12')->getFormattedValue());
            $this->assertSame($officer->name, (string) $sheet->getCell('C12')->getValue());
            $this->assertSame(3, $sheet->getCell('B9')->getValue());
            $this->assertSame(1, $sheet->getCell('D9')->getValue());
            $this->assertSame(1, $sheet->getCell('F9')->getValue());
            $this->assertSame(2, $sheet->getCell('E12')->getValue());
            $this->assertSame(1, $sheet->getCell('F12')->getValue());
            $this->assertSame(1, $sheet->getCell('G12')->getValue());
            $this->assertEqualsWithDelta(600 / 86400, $sheet->getCell('H12')->getValue(), 1e-10);
            $this->assertSame('12:00:00', $sessions->getCell('F12')->getFormattedValue());
            $this->assertSame('12:10:00', $sessions->getCell('G12')->getFormattedValue());
            $this->assertSame('Selesai', (string) $sessions->getCell('I12')->getValue());
            $this->assertSame(2, $sessions->getCell('E13')->getValue());
            $this->assertNull($sessions->getCell('G13')->getValue());
            $this->assertNull($sessions->getCell('H13')->getValue());
            $this->assertSame('Sedang istirahat', (string) $sessions->getCell('I13')->getValue());
            $this->assertSame('Belum selesai', (string) $sessions->getCell('I14')->getValue());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    public function test_break_recap_filters_and_protects_details_and_evidence(): void
    {
        $this->travelTo(now('Asia/Makassar')->setTime(12, 0)->utc());
        config(['monitoring.face.required'=>false]);
        $officer = User::where('username', 'petugas.kredit')->firstOrFail();
        $lead = User::where('username', 'kepala.kredit')->firstOrFail();
        $otherLead = User::where('username', 'kepala.pkb')->firstOrFail();
        $date = Access::today();
        $time = now('UTC')->subSeconds(8)->toIso8601String();
        $record = app(Attendance::class)->record($officer, [
            'action'=>'break_start', 'work_date'=>$date, 'attendance_version'=>0,
            'capture'=>['source'=>'camera', 'captured_at'=>$time, 'fix_at'=>$time,
                'lat'=>-3.29, 'lon'=>116.17, 'accuracy'=>14],
        ], (string) Str::uuid(), \Illuminate\Http\UploadedFile::fake()->image('istirahat.jpg'));
        $id = $record['events'][0]['id'];
        $url = '/panel/ringkasan?tab=istirahat&weekdays=0';

        $this->actingAs($lead)->get($url.'&break_status=active')
            ->assertOk()->assertSee('1 rekap harian')->assertSee('Lihat Foto');
        $this->get($url.'&break_status=complete')
            ->assertOk()->assertSee('Tidak ada sesi pada filter ini');
        $this->get($url.'&break_session='.$id)->assertOk()
            ->assertSee('Bukti mulai istirahat')
            ->assertSeeInOrder(['Sumber bukti', 'Kamera aplikasi', 'Diterima server', '12:00:00 WITA',
                'Jam pengambilan perangkat', '11:59:52 WITA', 'GPS perangkat', '-3.29000, 116.17000 · ±14 m'])
            ->assertSee('Jam selesai belum tercatat.');
        $this->get('/operasi/istirahat/foto/'.$id)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $export = $this->get('/operasi/rekap/istirahat?weekdays=0&break_status=active')->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'bpr-rekap-');
        try {
            file_put_contents($file, $export->streamedContent());
            $book = (new \PhpOffice\PhpSpreadsheet\Reader\Xlsx())->load($file);
            $this->assertSame(['Rekap Harian', 'Detail Sesi'], $book->getSheetNames());
            $this->assertSame('Sedang istirahat', (string) $book->getSheet(1)->getCell('I12')->getValue());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }

        $this->flushSession();
        $this->actingAs($otherLead)->get($url.'&break_session='.$id)->assertNotFound();
        $this->get('/operasi/istirahat/foto/'.$id)->assertNotFound();

        $filters = ['from'=>$date, 'to'=>$date, 'weekdays'=>false, 'break_status'=>'active'];
        $detail = app(\App\Domain\AttendanceReports::class)->load($lead, $filters);
        $this->assertSame(['Sedang istirahat'], array_column($detail['breaks'], 'status'));
        $closed = app(\App\Domain\AttendanceReports::class)->load($lead, array_replace($filters, ['break_status'=>'complete']));
        $this->assertSame([], $closed['breaks']);

        $this->travel(10)->minutes();
        $endTime = now('UTC')->subSeconds(5)->toIso8601String();
        app(Attendance::class)->record($officer, [
            'action'=>'break_end', 'work_date'=>$date, 'attendance_version'=>$record['version'],
            'capture'=>['source'=>'camera', 'captured_at'=>$endTime, 'fix_at'=>$endTime,
                'lat'=>-3.30, 'lon'=>116.18, 'accuracy'=>19],
        ], (string) Str::uuid(), \Illuminate\Http\UploadedFile::fake()->image('selesai.jpg', 96, 72));

        $this->actingAs($lead)->get($url.'&break_session='.$id)->assertOk()
            ->assertSeeInOrder(['Bukti selesai istirahat', 'Diterima server', '12:10:00 WITA',
                'Jam pengambilan perangkat', '12:09:55 WITA', 'GPS perangkat', '-3.30000, 116.18000 · ±19 m']);
    }

    public function test_retired_features_are_removed(): void {
        $this->actingAs(User::where('username','admin')->firstOrFail());
        $this->get('/panel/ringkasan')->assertOk()->assertDontSee('Definisi Indikator');
        foreach (['kinerja','indikator'] as $tab) {
            $this->get('/panel/ringkasan?tab='.$tab)->assertNotFound();
        }
        foreach (['target','realisasi/old','indikator','ekspor'] as $uri) {
            $this->post('/operasi/'.$uri)->assertNotFound();
        }
        foreach (['targets','actuals','indicators','definitions','exports','attendance_day_notes'] as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }
        $this->assertFalse(Schema::hasColumn('sessions_work','work_seconds'));
        $this->get('/operasi/rekap/istirahat')->assertOk();
        $this->get('/operasi/atk/rekap')->assertOk();
    }
}
