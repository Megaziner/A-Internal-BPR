<?php
use Illuminate\Support\Facades\{Artisan,DB,Schedule,Storage};
use App\Models\User;
Artisan::command('monitoring:admin {email} {username}',function(){
    $email=$this->argument('email');$name=$this->argument('username');$password=$this->secret('Sandi baru (minimum 12 karakter)');
    validator(compact('email','name','password'),['email'=>'required|email|unique:users,email','name'=>'required|alpha_dash|unique:users,username','password'=>'required|string|min:12'])->validate();
    DB::transaction(function()use($email,$name,$password){$u=User::create(['email'=>$email,'username'=>$name,'name'=>$name,'password'=>$password,'active'=>true]);$u->assignRole('admin');});
    $this->info('Admin dibuat.');
});
Artisan::command('monitoring:clean',function(){
    DB::table('attendance_face_grants')->where('expires_at','<',now('UTC')->subDay())->delete();
    $d=Storage::disk('local');
    foreach(['evidence','staging'] as $dir)foreach($d->files($dir) as $path){
        if($d->lastModified($path)>time()-86400)continue;
        $used=$dir==='evidence' && DB::table('attachments')->where('path',$path)->exists();
        if(!$used)$d->delete($path);
    }
});
Schedule::command('monitoring:clean')->daily()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
