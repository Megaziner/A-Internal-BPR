<?php

namespace Tests\Feature;

use App\Domain\Access;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class OfficerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_signs_in_using_web_session_and_submits_a_report_once(): void
    {
        $this->seed();
        $this->get('/petugas')->assertRedirect(route('petugas.login'));
        $this->get('/petugas/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
        $this->post('/petugas/masuk', ['username' => 'petugas.kredit', 'password' => config('monitoring.pilot_password')])
            ->assertRedirect(route('petugas.home'));
        $this->get('/petugas')->assertOk()->assertSee('bpr-petugas-app.js');
        $this->getJson('/petugas/data/hari')->assertOk()->assertJsonStructure(['user', 'attendance', 'kpi']);
        $type = DB::table('activity_types')->where('label', 'Kegiatan kredit')->value('id');
        $this->get('/petugas/kegiatan/'.$type)->assertOk()->assertSee('data-screen="form"', false);
        $this->getJson('/petugas/data/formulir/'.$type)->assertOk()
            ->assertJsonPath('type_id', $type)->assertJsonFragment(['label' => 'Jumlah debitur']);
        $headers = ['Accept' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()];
        $data = [
            'client_draft_id' => (string) Str::uuid(), 'work_date' => Access::today(), 'type_id' => $type,
            'form_version_id' => DB::table('forms')->where('type_id', $type)->value('id'),
            'payload' => ['mulai' => '08:00', 'selesai' => '09:00', 'jenis' => 'Survei', 'debitur' => 3, 'nasabah_survei' => 'Contoh Uji'],
            'evidence' => UploadedFile::fake()->image('survey.jpg'),
        ];
        $id = $this->post('/petugas/kegiatan/kirim', $data, $headers)->assertOk()->assertJsonPath('status', 'Tercatat')->json('id');
        $this->post('/petugas/kegiatan/kirim', $data, $headers)->assertOk()->assertJsonPath('id', $id);
        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->get('/petugas/laporan/'.$id)->assertOk()->assertSee('data-screen="report"', false);
        $proof = $this->getJson('/petugas/data/laporan/'.$id)->assertOk()
            ->assertJsonPath('revisions.0.payload.nasabah_survei', 'Contoh Uji')->json('revisions.0.file_id');
        $this->get('/petugas/data/foto/'.$proof)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->user('petugas.pdm'))->get('/petugas/laporan/'.$id)->assertNotFound();
        $this->getJson('/petugas/data/formulir/'.$type)->assertNotFound();
        $this->get('/petugas/data/foto/'.$proof)->assertNotFound();
        $this->actingAs($this->user('admin'))->get('/petugas')->assertForbidden();
        $this->getJson('/petugas/data/hari')->assertForbidden();
    }

    public function test_camera_evidence_is_validated_and_reused_on_retry(): void
    {
        $this->seed();
        $this->actingAs($this->user('petugas.pdm'));
        $this->travelTo(now('Asia/Makassar')->setTime(12, 0));
        config(['monitoring.face.required' => false]);
        $headers = ['Accept' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()];
        $data = ['action' => 'break_start', 'attendance_version' => 0, 'work_date' => Access::today()];
        $this->post('/petugas/istirahat', $data, $headers)->assertUnprocessable();
        $clock = now('UTC')->toIso8601String();
        $data += [
            'capture' => json_encode(['source' => 'camera', 'captured_at' => $clock, 'lat' => -3.3, 'lon' => 116.1, 'accuracy' => 15, 'fix_at' => $clock]),
            'photo' => UploadedFile::fake()->image('break.jpg'),
        ];
        $this->post('/petugas/istirahat', $data, $headers)->assertOk()->assertJsonPath('status', 'Istirahat');
        $this->post('/petugas/istirahat', $data, $headers)->assertOk()->assertJsonPath('break_count', 1);
        $this->assertDatabaseCount('break_evidence', 1);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
