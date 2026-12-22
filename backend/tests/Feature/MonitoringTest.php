<?php
namespace Tests\Feature;
use App\Domain\{Access,Reports};
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Tests\TestCase;
class MonitoringTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {parent::setUp();$this->seed();Storage::fake('local');}
    private function user(string $name):User{return User::where('username',$name)->firstOrFail();}
    public function test_mobile_break_retry_and_state(): void {
        $token=$this->postJson('/api/v1/auth/login',['username'=>'petugas.kredit','password'=>'Uat-only-2026!','device'=>'UAT'])->assertOk()->json('token');
        config(['monitoring.face.required'=>false]);
        $header=['Authorization'=>'Bearer '.$token,'Idempotency-Key'=>(string)Str::uuid(),'Accept'=>'application/json'];
        $endpoint='/api/v1/attendance/events';
        $p=['action'=>'break_start','attendance_version'=>0,'work_date'=>Access::today()];
        $now=now('UTC');
        $capture=['source'=>'camera','captured_at'=>$now->toIso8601String(),'fix_at'=>$now->toIso8601String(),
            'lat'=>-3.2984,'lon'=>116.1713,'accuracy'=>15];
        $this->postJson($endpoint,array_replace($p,['action'=>'clock_in']),$header)->assertUnprocessable();
        $this->postJson($endpoint,$p,$header)->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->post($endpoint,$p+['capture'=>json_encode(array_replace($capture,['accuracy'=>101])),
            'photo'=>UploadedFile::fake()->image('start.jpg')],$header)->assertUnprocessable()->assertJsonValidationErrors('capture.accuracy');
        $start=$p+['capture'=>json_encode($capture,JSON_THROW_ON_ERROR),'photo'=>UploadedFile::fake()->image('start.jpg',100,100)];
        $this->post($endpoint,$start,$header)->assertOk()->assertJsonPath('version',1)->assertJsonPath('status','Istirahat');
        $this->post($endpoint,$start,$header)->assertOk()->assertJsonCount(1,'events');
        $endHeader=array_replace($header,['Idempotency-Key'=>(string)Str::uuid()]);
        $end=array_replace($p,['action'=>'break_end','attendance_version'=>1]);
        $this->postJson($endpoint,$end,$endHeader)->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->post($endpoint,$end+['capture'=>json_encode($capture,JSON_THROW_ON_ERROR),
            'photo'=>UploadedFile::fake()->image('end.jpg',110,100)],$endHeader)
            ->assertOk()->assertJsonPath('status','Selesai istirahat')->assertJsonPath('available',[]);
        $secondStart = array_replace($start, [
            'attendance_version' => 2,
            'photo' => UploadedFile::fake()->image('second-start.jpg', 120, 100),
        ]);
        $this->post($endpoint, $secondStart, array_replace($header, ['Idempotency-Key' => (string)Str::uuid()]))
            ->assertConflict();
        $this->assertDatabaseCount('events',2);
        $this->assertDatabaseCount('break_evidence',2);
        $photoUrl='/operasi/istirahat/foto/'.DB::table('break_evidence')->value('event_id');
        $this->actingAs($this->user('kepala.pkb'),'web')->get($photoUrl)->assertNotFound();
        $this->actingAs($this->user('kepala.kredit'),'web')->get($photoUrl)->assertOk()->assertHeader('Content-Type','image/jpeg');
    }
    public function test_report_is_recorded_immediately_and_details_are_scoped(): void
    {
        $this->withoutVite();
        $officer = $this->user('petugas.kredit');
        $lead = $this->user('kepala.kredit');
        $other = $this->user('kepala.pkb');
        $draft = $this->reportDraft();
        $header = ['Authorization'=>'Bearer '.$officer->createToken('UAT', ['mobile'])->plainTextToken,
            'Idempotency-Key'=>(string) Str::uuid(), 'Accept'=>'application/json'];
        $body = ['evidence'=>UploadedFile::fake()->image('bukti.jpg')] + $draft;
        $endpoint = '/api/v1/reports';
        $id = $this->post($endpoint, $body, $header)->assertOk()->assertJsonPath('status', 'Tercatat')->json('id');
        $this->post($endpoint, $body, $header)->assertOk()->assertJsonPath('id', $id)->assertJsonPath('status', 'Tercatat');
        $this->assertDatabaseHas('reports', ['id'=>$id, 'status'=>'Tercatat', 'version'=>1]);
        $this->assertDatabaseCount('revisions', 1);
        $this->assertDatabaseCount('reviews', 0);

        DB::table('reports')->where('id', $id)->update(['status'=>'Dikirim']);
        DB::table('requests')->where('client_key', $header['Idempotency-Key'])->update([
            'result'=>json_encode(['id'=>$id, 'version'=>1, 'status'=>'Dikirim'], JSON_THROW_ON_ERROR),
        ]);
        $this->post($endpoint, $body, $header)->assertOk()->assertJsonPath('status', 'Tercatat');
        $this->getJson($endpoint, $header)->assertOk()->assertJsonPath('data.0.status', 'Tercatat');
        $this->getJson($endpoint.'/'.$id, $header)->assertOk()->assertJsonPath('status', 'Tercatat');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $file = DB::table('attachments')->value('id');
        $this->actingAs($lead, 'web')->get('/panel/ringkasan?tab=kegiatan&report='.$id)
            ->assertOk()->assertSee('Lihat detail')->assertSee('Tercatat')->assertDontSee('Minta revisi');
        $this->get('/operasi/bukti/'.$file)->assertOk();
        $this->post('/operasi/laporan/'.$id, ['version'=>1, 'decision'=>'return'])->assertNotFound();
        $this->flushSession();
        $this->actingAs($other, 'web')->get('/operasi/bukti/'.$file)->assertNotFound();
        $this->get('/panel/ringkasan?tab=kegiatan&report='.$id)->assertNotFound();
    }

    public function test_legacy_report_revision_is_recorded_on_resubmission(): void
    {
        $officer = $this->user('petugas.kredit');
        $lead = $this->user('kepala.kredit');
        $draft = $this->reportDraft();
        $proof = UploadedFile::fake()->image('bukti.jpg');
        $reports = app(Reports::class);
        $id = $reports->submit($officer, $draft, $proof, (string) Str::uuid())['id'];
        DB::table('reports')->where('id', $id)->update(['status'=>'Perlu revisi']);
        DB::table('reviews')->insert(['id'=>Access::id(), 'reviewer_id'=>$lead->id,
            'revision_id'=>DB::table('revisions')->where('report_id',$id)->value('id'),
            'decision'=>'Perlu revisi', 'note'=>'Lengkapi catatan', 'reviewed_at'=>now()]);

        $this->assertSame('Perlu revisi', $reports->detail($officer, $id)['status']);
        $updated = $reports->submit($officer, $draft+['version'=>1], $proof, (string) Str::uuid(), $id);
        $this->assertSame(['id'=>$id, 'version'=>2, 'status'=>'Tercatat'], $updated);
        $this->assertDatabaseHas('reports', ['id'=>$id, 'status'=>'Tercatat', 'version'=>2]);
        $this->assertDatabaseCount('reviews', 1);
        $this->assertSame('Lengkapi catatan', $reports->detail($officer, $id)['revisions']->last()->note);
    }

    private function reportDraft(): array
    {
        $type = DB::table('activity_types')->where('label','Kegiatan kredit')->value('id');
        return ['work_date'=>Access::today(), 'type_id'=>$type, 'client_draft_id'=>(string) Str::uuid(),
            'form_version_id'=>DB::table('forms')->where('type_id',$type)->value('id'),
            'payload'=>['mulai'=>'08:00', 'selesai'=>'09:15', 'debitur'=>1, 'jenis'=>'Survei', 'nasabah_survei'=>'Fiktif A']];
    }

    public function test_home_and_removed_mobile_routes(): void {
        $officer=$this->user('petugas.kredit');
        $headers=['Authorization'=>'Bearer '.$officer->createToken('UAT', ['mobile'])->plainTextToken];
        $this->getJson('/api/v1/home',$headers)->assertOk()
            ->assertJsonStructure(['user','attendance'])->assertJsonMissingPath('performance');
        $this->getJson('/api/v1/attendance/corrections',$headers)->assertOk()->assertJsonPath('data',[]);
        $this->postJson('/api/v1/attendance/corrections',[],$headers)->assertForbidden();
        $this->getJson('/api/v1/performance',$headers)->assertNotFound();
        $this->postJson('/api/v1/performance/actuals',[],$headers)->assertNotFound();
    }
}
