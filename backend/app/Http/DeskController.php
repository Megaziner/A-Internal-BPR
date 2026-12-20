<?php
namespace App\Http;
use App\Domain\{Access,Attendance,Catalog,Reports};
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
class DeskController {
    private function done(string $message){return back()->with('notice',$message);}
    private function decision(Request $r): array {
        $p=$r->validate(['decision'=>'required|in:approve,return','note'=>'nullable|required_if:decision,return|string|max:1000']);return [$p['decision']==='approve',$p['note']??''];
    }
    public function correct(Request $r,string $id,Attendance $s){$s->decide($r->user(),$id,...$this->decision($r));return $this->done('Keputusan koreksi disimpan.');}
    public function file(Request $r,string $id,Reports $s){return $s->file($r->user(),$id);}
    public function previewFile(Request $r,string $id,Reports $s){return $s->file($r->user(),$id,true);}
    public function team(Request $r){
        Gate::authorize('manage-catalog');
        $p=$r->validate(['name'=>'required|string|max:80|unique:teams,name']);
        try {
            DB::transaction(function()use($p,$r){
                $id=DB::table('teams')->insertGetId($p);
                Access::audit($r->user(),'Tambah tim',$id);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name'=>'Nama tim sudah digunakan.']);
        }
        return redirect('/panel/ringkasan?tab=tim')->with('notice','Tim baru berhasil ditambahkan.');
    }
    public function type(Request $r){
        Gate::authorize('manage-catalog');$p=$r->validate(['team_id'=>'required|exists:teams,id','label'=>'required|string|max:80']);
        try {
            DB::transaction(function()use($p,$r){
                $id=Access::id();
                DB::table('activity_types')->insert($p+['id'=>$id]);
                Access::audit($r->user(),'Tambah jenis kegiatan',$id);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['label'=>'Nama jenis kegiatan sudah dipakai pada tim ini. Periksa daftar aktif dan arsip.']);
        }
        return redirect('/panel/ringkasan?'.http_build_query(['tab'=>'jenis','team_id'=>$p['team_id']]))->with('notice','Jenis kegiatan disimpan. Terbitkan formulirnya.');
    }
    public function removeType(Request $request, Catalog $catalog, string $id)
    {
        Gate::authorize('manage-catalog');
        $team = $request->validate(['team_id' => 'nullable|integer|min:1'])['team_id'] ?? null;
        $removed = $catalog->removeType($request->user(), $id);
        return redirect('/panel/ringkasan?'.http_build_query(['tab' => 'jenis', 'team_id' => $team]))
            ->with('notice', $removed ? 'Jenis kegiatan dihapus.' : 'Jenis kegiatan dipindahkan ke Arsip.');
    }

    public function restoreType(Request $request, Catalog $catalog, string $id)
    {
        Gate::authorize('manage-catalog');
        $team = $request->validate(['team_id' => 'nullable|integer|min:1'])['team_id'] ?? null;
        $catalog->restoreType($request->user(), $id);
        return redirect('/panel/ringkasan?'.http_build_query(['tab' => 'jenis', 'arsip' => 1, 'team_id' => $team]))
            ->with('notice', 'Jenis kegiatan dikembalikan ke daftar aktif.');
    }

    public function form(Request $request, Catalog $catalog)
    {
        Gate::authorize('manage-catalog');
        $data = $request->validate([
            'type_id' => 'required|ulid', 'team_id' => 'nullable|integer|min:1',
            'base_version' => 'required|integer|min:0', 'base_hash' => 'required|string|size:64',
            'mode' => 'required|in:draft,publish', 'fields' => 'required|array',
        ]);
        $request->validate([
            'fields.*' => 'array', 'fields.*.remove' => 'nullable', 'fields.*.required' => 'nullable',
            'fields.*.options' => 'nullable|string', 'fields.*.options_lines' => 'nullable|string',
            'fields.*.when' => 'nullable|string|max:40', 'fields.*.value' => 'nullable|string|max:100',
        ]);
        $fields = [];
        foreach ($data['fields'] as $field) {
            if (!empty($field['remove'])) {
                continue;
            }
            $field['required'] = !empty($field['required']);
            $options = array_key_exists('options_lines', $field)
                ? preg_split('/\R/u', $field['options_lines'] ?? '') : explode('|', $field['options'] ?? '');
            $field['options'] = array_values(array_filter(array_map('trim', $options ?: []), fn ($option) => $option !== ''));
            $fields[] = $field;
        }
        $data['fields'] = $fields;
        $publish = $data['mode'] === 'publish';
        $url = '/panel/ringkasan?'.http_build_query([
            'tab' => 'formulir', 'type' => $data['type_id'], 'team_id' => $data['team_id'] ?? null,
        ]);
        try {
            $catalog->form($request->user(), $data, $publish);
        } catch (HttpExceptionInterface $error) {
            if ($request->expectsJson() || !in_array($error->getStatusCode(), [404, 409], true)) {
                throw $error;
            }
            return redirect($url)->withErrors(['formulir' => $error->getMessage() ?: 'Jenis kegiatan sudah tidak tersedia.']);
        }
        return redirect($url)->with('notice', $publish ? 'Versi formulir diterbitkan.' : 'Draf formulir disimpan.');
    }
    public function account(Request $r,Catalog $s){
        Gate::authorize('manage-catalog');$id=$r->validate(['id'=>'nullable|integer|exists:users,id'])['id']??null;
        $passwordRule=$r->boolean('confirm_new_password') ? 'required|string|min:8|max:72|confirmed' : 'nullable|string|min:8|max:72';
        $username = $r->input('username');
        $usernameFormat = is_string($username) && str_contains($username, '@')
            ? 'email'
            : 'regex:/^[\p{L}\p{M}\p{N}_.-]+$/uD';
        $p=$r->validate(['username'=>['required','string',$usernameFormat,'max:80',Rule::unique('users')->ignore($id)],'email'=>['required','email','max:120',Rule::unique('users')->ignore($id)],
            'name'=>'required|string|max:100','role'=>'required|in:petugas,kepala,admin,manajemen','teams'=>'nullable|array','teams.*'=>'integer|exists:teams,id','password'=>$passwordRule]);
        $s->account($r->user(),$p+['id'=>$id,'active'=>$r->boolean('active')]);
        if($r->boolean('from_account_workspace')){
            return redirect('/panel/ringkasan?tab=akun')->with('notice','Akun disimpan dan token perangkat sebelumnya dicabut.');
        }
        return $this->done('Akun disimpan dan token perangkat sebelumnya dicabut.');
    }
    public function resetPassword(Request $r,string $id,Catalog $s){
        Gate::authorize('manage-catalog');
        $p=$r->validate(['password'=>'required|string|min:8|max:72|confirmed']);
        $s->resetPassword($r->user(),$id,$p['password']);
        return redirect('/panel/ringkasan?tab=akun')->with('notice','Password diperbarui dan token perangkat sebelumnya dicabut.');
    }
    public function revoke(Request $r,string $id){Gate::authorize('manage-catalog');$u=User::findOrFail($id);$u->tokens()->delete();Access::audit($r->user(),'Cabut token',$id);return $this->done('Token perangkat dicabut.');}
}
