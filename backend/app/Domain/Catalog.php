<?php
namespace App\Domain;
use App\Models\User;
use Illuminate\Support\Facades\{DB,Gate};
class Catalog {
    public function form(User $u,array $p,bool $publish): string {
        Gate::forUser($u)->authorize('manage-catalog');
        return DB::transaction(function()use($u,$p,$publish){
            $type=DB::table('activity_types')->where('id',$p['type_id'])->lockForUpdate()->first();abort_unless($type,404);
            $fields=Forms::checkSchema($p['fields']);
            FundingKpi::protectForm($type->id, $fields);
            $versions=DB::table('forms')->where('type_id',$type->id);
            $draft=(clone $versions)->where('state','draft')->first();$latest=(clone $versions)->max('version')??0;
            abort_unless((int)$p['base_version']===(int)$latest,409,'Versi sudah berubah. Buka ulang editor.');
            $head=(clone $versions)->orderByDesc('version')->first();
            abort_unless(hash_equals(hash('sha256',$head->fields??''),$p['base_hash']),409,'Isi draf telah berubah. Buka ulang editor.');
            $data=['fields'=>json_encode($fields,JSON_THROW_ON_ERROR),'state'=>$publish?'published':'draft','published_at'=>$publish?now():null,'author_id'=>$u->id];
            $id=$draft->id??Access::id();
            if($draft)DB::table('forms')->where('id',$id)->update($data);
            else DB::table('forms')->insert($data+['id'=>$id,'type_id'=>$type->id,'version'=>$latest+1]);
            Access::audit($u,$publish?'Terbitkan formulir':'Simpan rancangan formulir',$id);return $id;
        });
    }
    public function resetPassword(User $actor,string $id,string $password): void {
        Gate::forUser($actor)->authorize('manage-catalog');
        DB::transaction(function() use($actor,$id,$password){
            $user=User::lockForUpdate()->findOrFail($id);
            $user->password=$password;
            $user->setRememberToken(null);
            $user->save();
            $user->tokens()->delete();
            Access::audit($actor,'Reset password akun',$user->id);
        },3);
    }
    public function account(User $actor,array $p): void {
        Gate::forUser($actor)->authorize('manage-catalog');
        DB::transaction(function()use($actor,$p){
            $user=!empty($p['id'])?User::lockForUpdate()->findOrFail($p['id']):new User();
            abort_if($user->id===$actor->id && (!$p['active'] || $p['role']!=='admin'),422,'Pertahankan akses pengelola yang sedang digunakan.');
            $user->fill(collect($p)->only(['username','email','name','active'])->all());
            if(!empty($p['password']))$user->password=$p['password'];
            abort_unless($user->exists || !empty($p['password']),422,'Sandi wajib untuk akun baru.');
            $oldRole=$user->exists?$user->getRoleNames()->first():null;
            $user->save();$user->syncRoles([$p['role']]);$user->tokens()->delete();
            $new=in_array($p['role'],['petugas','kepala'])?array_unique(array_map('intval',$p['teams']??[])):[];
            abort_if(($p['role']==='petugas' && count($new)!==1) || ($p['role']==='kepala' && !$new),422,'Periksa cakupan tim.');
            $date=Access::today();$old=Access::teams($user,$date);
            foreach(($oldRole===$p['role']?array_diff($old,$new):$old) as $team){
                $q=DB::table('assignments')->where(['user_id'=>$user->id,'team_id'=>$team])->whereNull('ends_on');
                if((clone $q)->where('starts_on',$date)->exists())$q->delete();
                else $q->update(['ends_on'=>now('Asia/Makassar')->subDay()->toDateString()]);
            }
            foreach(($oldRole===$p['role']?array_diff($new,$old):$new) as $team)DB::table('assignments')->insert(['user_id'=>$user->id,'team_id'=>$team,'assignment_role'=>$p['role'],'starts_on'=>$date]);
            activity('monitoring')->causedBy($actor)->withProperties(['reference'=>$user->id,'teams_before'=>$old,'teams_after'=>$new,'role'=>$p['role'],'active'=>(bool)$p['active']])->log('Pengaturan akun');
        });
    }
}
