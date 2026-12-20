<?php
namespace Database\Seeders;
use App\Domain\{Access,Forms,KatalogAwal};
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        DB::transaction(function(){
            foreach(['admin','manajemen','kepala','petugas'] as $role)Role::findOrCreate($role,'web');
            if (is_file(KatalogAwal::path())) {
                $this->call(KonfigurasiAwalBprSeeder::class);
                return;
            }
            $team=[];
            foreach(['PKB','Kredit','PDM'] as $name){
                DB::table('teams')->updateOrInsert(['name'=>$name]);$team[$name]=DB::table('teams')->where('name',$name)->value('id');
            }
            $field=fn($key,$label,$type='text',$required=true,$extra=[])=>compact('key','label','type','required')+$extra;
            $choice=fn($key,$label,$options)=>$field($key,$label,'choice',true,['options'=>$options]);
            $forms=[
                ['PKB','Kunjungan pembayaran',[$field('referensi','Referensi nasabah','text',false),$choice('pembayaran','Keterangan pembayaran',['Bayar','Tidak Bayar','Lainnya']),$field('catatan','Catatan pembayaran'),$field('tindak_lanjut','Tindak lanjut','text',false)]],
                ['Kredit','Kegiatan kredit',[$choice('jenis','Kegiatan',['Survei','Analisis','Prospek','Lainnya']),$field('debitur','Jumlah debitur','number'),
                    ...array_map(fn($s)=>$field('nasabah_'.strtolower($s),'Nasabah '.strtolower($s),'text',true,['when'=>'jenis','value'=>$s]),['Survei','Analisis','Prospek']),
                    $field('lainnya','Keterangan lainnya','text',true,['when'=>'jenis','value'=>'Lainnya'])]],
                ['PDM','Tabungan Simple dan Penabung Besar',[$choice('jenis','Kegiatan',['Mengambil tabungan','Mengantar penarikan','Prospek penabung besar','Lainnya']),$field('catatan','Catatan','text',false)]],
                ['PDM','Tabungan Tauman',[$field('catatan','Catatan kegiatan','text',false)]]];
            foreach($forms as [$name,$label,$fields]){
                $q=DB::table('activity_types')->where(['team_id'=>$team[$name],'label'=>$label]);$id=$q->value('id');
                if(!$id){$id=Access::id();DB::table('activity_types')->insert(['id'=>$id,'team_id'=>$team[$name],'label'=>$label]);}
                if(DB::table('forms')->where('type_id',$id)->exists())continue;
                $schema=Forms::checkSchema([$field('mulai','Waktu mulai','time'),$field('selesai','Waktu selesai','time'),...$fields,$field('bukti','Bukti kegiatan','evidence')]);
                DB::table('forms')->insert(['id'=>Access::id(),'type_id'=>$id,'version'=>1,'state'=>'published','fields'=>json_encode($schema),'published_at'=>now()]);
            }
            $pw=config('monitoring.pilot_password');
            if(!app()->environment(['local','testing']) || !$pw)return;
            if(mb_strlen($pw)<8)throw new \RuntimeException('PILOT_PASSWORD minimal 8 karakter.');
            $accounts=[['admin','admin',null],['manajemen','manajemen',null]];
            foreach(array_keys($team) as $g)foreach(['petugas','kepala'] as $role)$accounts[]=[$role.'.'.strtolower($g),$role,$g];
            foreach($accounts as [$name,$role,$g]){
                if(User::where('username',$name)->exists())continue;
                $u=User::create(['username'=>$name,'name'=>ucwords(str_replace('.',' ',$name)),'email'=>$name.'@pilot.test','password'=>$pw,'active'=>true]);$u->assignRole($role);
                if($g)DB::table('assignments')->insert(['user_id'=>$u->id,'team_id'=>$team[$g],'assignment_role'=>$role,'starts_on'=>'2020-01-01']);
            }
        });
    }
}
