<?php

namespace Tests\Feature;

use App\Domain\{Access, Reports, TeamKpi};
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ActivityCatalogueTest extends TestCase
{
    use RefreshDatabase;

    private int $team;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->team = (int) DB::table('teams')->where('name', 'Kredit')->value('id');
        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_editor_saves_and_publishes_versions_through_the_panel_routes(): void
    {
        $type = DB::table('activity_types')->where('label', 'Kegiatan kredit')->first();
        $editor = $this->editorUrl($type->id);
        $list = '/panel/ringkasan?tab=jenis&team_id='.$this->team;
        $this->get($list)->assertOk()->assertSee('Buka editor')->assertSee('type='.$type->id, false);
        $this->get($editor)->assertOk()->assertSee('Kolom formulir')->assertSee(route('catalog.forms.store'), false);

        $published = DB::table('forms')->where(['type_id' => $type->id, 'state' => 'published'])->first();
        $fields = json_decode($published->fields, true, flags: JSON_THROW_ON_ERROR);
        foreach ($fields as &$field) {
            $field['options_lines'] = implode("\n", $field['options'] ?? []);
            unset($field['options']);
        }
        unset($field);
        $fields[0]['label'] = 'Waktu mulai survei';
        $draft = $this->formInput($type->id, 'draft', $fields, $published);
        $this->post(route('catalog.forms.store'), $draft)->assertRedirect($editor)->assertSessionHasNoErrors();

        $new = DB::table('forms')->where(['type_id' => $type->id, 'state' => 'draft'])->first();
        $this->assertEquals($published->version + 1, $new->version);
        $this->assertSame('Waktu mulai survei', json_decode($new->fields, true)[0]['label']);
        $this->from($editor)->post(route('catalog.forms.store'), $draft)
            ->assertRedirect($editor)->assertSessionHasErrors('formulir');
        $this->get($editor)->assertOk()->assertSee('Versi sudah berubah');

        $this->post(route('catalog.forms.store'), $this->formInput($type->id, 'publish', $fields, $new))
            ->assertRedirect($editor)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('forms', ['id' => $new->id, 'state' => 'published']);
        $this->assertDatabaseHas('forms', ['id' => $published->id, 'state' => 'published']);
        $this->get($editor)->assertOk()->assertSee('Waktu mulai survei');
    }

    public function test_admin_can_delete_an_unused_draft_and_only_admin_can_change_the_catalogue(): void
    {
        $type = $this->createType('Draf kunjungan uji');
        $editor = $this->editorUrl($type);
        $this->post(route('catalog.forms.store'), $this->formInput($type, 'draft', $this->timeFields()))
            ->assertRedirect($editor)->assertSessionHasNoErrors();

        $delete = route('catalog.types.destroy', $type);
        $this->get('/panel/ringkasan?tab=jenis&hapus='.$type)->assertOk()
            ->assertSee('Hapus jenis kegiatan')->assertSee($delete, false);

        $this->flushSession();
        $lead = User::where('username', 'kepala.kredit')->firstOrFail();
        $this->actingAs($lead)->deleteJson($delete)->assertForbidden();
        $this->postJson(route('catalog.types.restore', $type))->assertForbidden();
        $this->postJson(route('catalog.forms.store'), $this->formInput($type, 'draft', $this->timeFields()))->assertForbidden();
        $this->assertDatabaseHas('activity_types', ['id' => $type]);

        $this->flushSession();
        $this->actingAs($this->admin)->post($delete, ['_method' => 'DELETE', 'team_id' => $this->team])
            ->assertRedirect('/panel/ringkasan?tab=jenis&team_id='.$this->team)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('activity_types', ['id' => $type]);
        $this->assertDatabaseMissing('forms', ['type_id' => $type]);
        $this->get($editor)->assertOk()->assertSee('Formulir tidak tersedia');
    }

    public function test_archiving_hides_new_intake_and_preserves_reports_revisions_and_kpi(): void
    {
        $label = 'Kunjungan kredit uji arsip';
        $type = $this->createType($label);
        $this->post(route('catalog.forms.store'), $this->formInput($type, 'publish', $this->timeFields()))
            ->assertRedirect($this->editorUrl($type))->assertSessionHasNoErrors();
        $form = DB::table('forms')->where('type_id', $type)->first();
        $month = substr(Access::today(), 0, 7);
        $rule = [
            'team_id' => $this->team, 'month' => $month, 'label' => 'Jumlah kunjungan uji', 'unit' => 'laporan',
            'source_type' => 'report', 'form_id' => $type, 'calculation' => 'count', 'enabled' => 1,
        ];
        $this->post(route('kpi.manage.save'), $rule)->assertRedirect()->assertSessionHasNoErrors();
        $metric = DB::table('kpi_metrics')->where('activity_type_id', $type)->first();
        $officer = User::where('username', 'petugas.kredit')->firstOrFail();
        $draft = [
            'client_draft_id' => (string) Str::uuid(), 'work_date' => Access::today(), 'type_id' => $type,
            'form_version_id' => $form->id, 'payload' => ['mulai' => '08:00', 'selesai' => '08:30'],
        ];
        $report = app(Reports::class)->submit($officer, $draft, null, (string) Str::uuid())['id'];

        $this->delete(route('catalog.types.destroy', $type))->assertRedirect('/panel/ringkasan?tab=jenis');
        $this->assertNotNull(DB::table('activity_types')->where('id', $type)->value('archived_at'));
        $this->assertDatabaseHas('forms', ['id' => $form->id, 'state' => 'published']);
        $this->assertDatabaseHas('reports', ['id' => $report, 'type_id' => $type]);
        $this->get('/panel/ringkasan?tab=jenis&arsip=1')->assertOk()->assertSee($label)->assertSee('Pulihkan');
        $this->get($this->editorUrl($type))->assertOk()->assertSee('Jenis kegiatan diarsipkan');
        $this->postJson(route('catalog.forms.store'), $this->formInput($type, 'publish', $this->timeFields(), $form))
            ->assertConflict();
        $this->postJson(route('kpi.manage.save'), array_replace($rule, ['label' => 'Indikator baru uji arsip']))
            ->assertUnprocessable()->assertJsonValidationErrors('form_id');
        $score = app(TeamKpi::class)->summary($this->admin, $this->team, $month);
        $this->assertSame(1, $score['totals'][$metric->id]['actual']);

        DB::table('reports')->where('id', $report)->update(['status' => Reports::REVISION_REQUIRED]);
        $this->flushSession();
        $this->actingAs($officer)->get('/petugas/kegiatan')->assertOk()->assertDontSee($label);
        $this->get('/petugas/kegiatan/'.$type)->assertNotFound();
        $this->get('/petugas/laporan/'.$report.'/revisi')->assertOk()->assertSee($label);
        $headers = ['Accept' => 'application/json', 'Idempotency-Key' => (string) Str::uuid()];
        $this->postJson('/petugas/kegiatan/kirim', array_replace($draft, ['client_draft_id' => (string) Str::uuid()]), $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('type_id');
        $this->postJson('/petugas/laporan/'.$report.'/revisi', $draft + ['version' => 1], $headers)
            ->assertOk()->assertJsonPath('version', 2);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $token = $officer->createToken('Uji katalog Android', ['mobile'])->plainTextToken;
        $this->getJson('/api/v1/activity-types', ['Authorization' => 'Bearer '.$token])->assertOk()
            ->assertJsonMissing(['id' => $type, 'label' => $label]);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->admin, 'web')->post(route('catalog.types.restore', $type))
            ->assertRedirect('/panel/ringkasan?tab=jenis&arsip=1');
        $this->assertDatabaseHas('activity_types', ['id' => $type, 'archived_at' => null]);
        $this->flushSession();
        $this->actingAs($officer, 'web')->get('/petugas/kegiatan')->assertOk()->assertSee($label);
    }

    private function createType(string $label): string
    {
        $this->post(route('catalog.types.store'), ['team_id' => $this->team, 'label' => $label])
            ->assertRedirect('/panel/ringkasan?tab=jenis&team_id='.$this->team)->assertSessionHasNoErrors();
        return DB::table('activity_types')->where(['team_id' => $this->team, 'label' => $label])->value('id');
    }

    private function editorUrl(string $type): string
    {
        return '/panel/ringkasan?tab=formulir&type='.$type.'&team_id='.$this->team;
    }

    private function formInput(string $type, string $mode, array $fields, ?object $form = null): array
    {
        return ['type_id' => $type, 'team_id' => $this->team, 'mode' => $mode, 'fields' => $fields,
            'base_version' => $form?->version ?? 0, 'base_hash' => hash('sha256', $form?->fields ?? '')];
    }

    private function timeFields(): array
    {
        return [
            ['key' => 'mulai', 'label' => 'Waktu mulai', 'type' => 'time', 'required' => 1],
            ['key' => 'selesai', 'label' => 'Waktu selesai', 'type' => 'time', 'required' => 1],
        ];
    }
}
