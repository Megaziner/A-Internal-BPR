<?php
namespace App\Http;
use App\Domain\{Access,Attendance,Catalog,Reports};
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
            throw ValidationException::withMessages(['label'=>'Jenis kegiatan sudah ada pada tim ini.']);
        }
        return redirect('/panel/ringkasan?'.http_build_query(['tab'=>'jenis','team_id'=>$p['team_id']]))->with('notice','Jenis kegiatan disimpan. Terbitkan formulirnya.');
    }
    public function form(Request $r,Catalog $s){
        Gate::authorize('manage-catalog');$p=$r->validate(['type_id'=>'required|ulid','base_version'=>'required|integer','base_hash'=>'required|string|size:64','mode'=>'required|in:draft,publish','fields'=>'required|array']);
        $r->validate([
            'fields.*'=>'array','fields.*.remove'=>'nullable','fields.*.required'=>'nullable',
            'fields.*.options'=>'nullable|string','fields.*.options_lines'=>'nullable|string',
        ]);
        $fields=[];foreach($p['fields'] as $f){
            if(!empty($f['remove']))continue;
            $f['required']=!empty($f['required']);
            $options=array_key_exists('options_lines',$f)
                ? preg_split('/\R/u',$f['options_lines']??'') : explode('|',$f['options']??'');
            $f['options']=array_values(array_filter(array_map('trim',$options),fn($v)=>$v!==''));
            $fields[]=$f;
        }
        $p['fields']=$fields;$s->form($r->user(),$p,$p['mode']==='publish');return $this->done('Versi formulir disimpan.');
    }
    public function account(Request $r,Catalog $s){
        Gate::authorize('manage-catalog');$id=$r->validate(['id'=>'nullable|integer|exists:users,id'])['id']??null;
        $passwordRule=$r->boolean('confirm_new_password') ? 'required|string|min:12|max:72|confirmed' : 'nullable|string|min:12|max:72';
        $p=$r->validate(['username'=>['required','string','regex:/^[\p{L}\p{M}\p{N}_.-]+$/uD','max:80',Rule::unique('users')->ignore($id)],'email'=>['required','email','max:120',Rule::unique('users')->ignore($id)],
            'name'=>'required|string|max:100','role'=>'required|in:petugas,kepala,admin,manajemen','teams'=>'nullable|array','teams.*'=>'integer|exists:teams,id','password'=>$passwordRule]);
        $s->account($r->user(),$p+['id'=>$id,'active'=>$r->boolean('active')]);
        if($r->boolean('from_account_workspace')){
            return redirect('/panel/ringkasan?tab=akun')->with('notice','Akun disimpan dan token perangkat sebelumnya dicabut.');
        }
        return $this->done('Akun disimpan dan token perangkat sebelumnya dicabut.');
    }
    public function resetPassword(Request $r,string $id,Catalog $s){
        Gate::authorize('manage-catalog');
        $p=$r->validate(['password'=>'required|string|min:12|max:72|confirmed']);
        $s->resetPassword($r->user(),$id,$p['password']);
        return redirect('/panel/ringkasan?tab=akun')->with('notice','Password diperbarui dan token perangkat sebelumnya dicabut.');
    }
    public function revoke(Request $r,string $id){Gate::authorize('manage-catalog');$u=User::findOrFail($id);$u->tokens()->delete();Access::audit($r->user(),'Cabut token',$id);return $this->done('Token perangkat dicabut.');}
}
