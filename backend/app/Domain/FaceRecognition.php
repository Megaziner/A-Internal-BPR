<?php
namespace App\Domain;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Crypt,DB,Http};

final class FaceRecognition
{
    public function enroll(User $admin, User $officer, UploadedFile $photo): void
    {
        abort_unless($officer->active && $officer->hasRole('petugas'),422,'Pilih petugas aktif.');
        $reply = $this->request('enroll',['image'=>$this->image($photo)]);
        $feature = $reply['embedding'] ?? null;
        abort_unless(is_array($feature) && count($feature)===128,503,'Model wajah mengembalikan data yang tidak lengkap.');
        DB::transaction(function() use($admin,$officer,$feature){
            User::query()->lockForUpdate()->findOrFail($officer->id);
            DB::table('attendance_face_profiles')->updateOrInsert(['user_id'=>$officer->id],[
                'template'=>Crypt::encryptString(json_encode($feature,JSON_THROW_ON_ERROR)),
                'enrolled_by'=>$admin->id,'updated_at'=>now('UTC'),
            ]);
            DB::table('attendance_face_grants')->where('user_id',$officer->id)->delete();
            Access::audit($admin,'Pendaftaran wajah istirahat',$officer->id);
        });
    }

    public function remove(User $admin, User $officer): void
    {
        DB::transaction(function() use($admin,$officer){
            User::query()->lockForUpdate()->findOrFail($officer->id);
            DB::table('attendance_face_profiles')->where('user_id',$officer->id)->delete();
            DB::table('attendance_face_grants')->where('user_id',$officer->id)->delete();
            Access::audit($admin,'Hapus pendaftaran wajah',$officer->id);
        });
    }

    public function issue(User $u,array $p,UploadedFile $photo, Attendance $attendance): array
    {
        abort_unless(config('monitoring.face.required'),409,'Verifikasi wajah belum aktif.');
        abort_unless($p['work_date']===Access::today(),409,'Tanggal WITA telah berubah.');
        $state=$attendance->view($u->id,$p['work_date']);
        abort_unless((int)$state['version']===(int)$p['attendance_version'] && in_array($p['action'],$state['available'],true),409,'Tindakan istirahat telah berubah.');
        $sealed=DB::table('attendance_face_profiles')->where('user_id',$u->id)->value('template');
        abort_unless($sealed,422,'Wajah belum terdaftar. Hubungi admin atau ajukan koreksi.');
        $image=$this->image($photo);
        $imageDigest=hash('sha256',$image);
        $reply=$this->request('verify',[
            'image'=>$image,
            'embedding'=>json_decode(Crypt::decryptString($sealed),true,flags:JSON_THROW_ON_ERROR),
        ]);
        abort_unless(($reply['match']??null)===true && ($reply['live']??null)===true,422,'Wajah belum cocok atau pemeriksaan anti-spoof gagal.');
        $token=bin2hex(random_bytes(32));
        DB::transaction(function()use($u,$p,$sealed,$token,$imageDigest){
            $actor=User::query()->lockForUpdate()->findOrFail($u->id);
            abort_unless($actor->active && $actor->hasRole('petugas'),403);
            abort_unless(DB::table('attendance_face_profiles')->where('user_id',$u->id)->value('template')===$sealed,409,'Pendaftaran wajah berubah. Ulangi verifikasi.');
            abort_if(DB::table('attendance_face_grants')->where(['user_id'=>$u->id,'image_digest'=>$imageDigest])->exists(),422,'Ambil foto baru untuk setiap verifikasi.');
            DB::table('attendance_face_grants')->insert([
                'digest'=>hash('sha256',$token),'image_digest'=>$imageDigest,'user_id'=>$u->id,'work_date'=>$p['work_date'],
                'action'=>$p['action'],'version'=>$p['attendance_version'],'created_at'=>now('UTC'),'expires_at'=>now('UTC')->addSeconds(120),
            ]);
        });
        return ['face_grant'=>$token,'expires_in'=>120];
    }

    /** Called inside the same transaction as the attendance event. */
    public function consume(User $u,array $p): ?string
    {
        if (!config('monitoring.face.required')) return null;
        $token=$p['face_grant']??null;
        abort_unless(is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token),422,'Verifikasi wajah diperlukan sebelum mencatat istirahat.');
        $q=DB::table('attendance_face_grants')->where([
            'digest'=>hash('sha256',$token),'user_id'=>$u->id,'work_date'=>$p['work_date'],
            'action'=>$p['action'],'version'=>$p['attendance_version'],
        ])->whereNull('used_at')->where('expires_at','>',now('UTC'));
        $grant=$q->lockForUpdate()->first();
        abort_unless($grant,422,'Verifikasi wajah tidak berlaku. Ambil ulang foto.');
        $q->update(['used_at'=>now('UTC')]);
        return $grant->created_at;
    }

    private function image(UploadedFile $file): string
    {
        $bytes = file_get_contents($file->getRealPath());
        abort_unless(is_string($bytes) && strlen($bytes)>0 && strlen($bytes)<=3072*1024,422,'Foto wajah tidak dapat dibaca.');
        return base64_encode($bytes);
    }

    private function request(string $path,array $data): array
    {
        $url=rtrim(config('monitoring.face.url',''),'/');
        $secret=config('monitoring.face.secret');
        abort_unless(in_array(parse_url($url,PHP_URL_HOST),['127.0.0.1','localhost'],true) && is_string($secret) && strlen($secret)>=32,
            503,'Layanan wajah lokal belum dikonfigurasi.');
        try {
            $r=Http::acceptJson()->withToken($secret)->connectTimeout(2)->timeout(12)->withOptions(['allow_redirects'=>false])->post($url.'/'.$path,$data);
        } catch (ConnectionException) {
            abort(503,'Layanan wajah lokal belum tersedia.');
        }
        abort_if($r->status()===422,422,'Pastikan hanya satu wajah terlihat jelas, lalu ambil foto baru.');
        abort_unless($r->successful(),503,'Layanan wajah belum siap. Hubungi admin.');
        $json=$r->json();
        abort_unless(is_array($json),503,'Respons layanan wajah tidak valid.');
        return $json;
    }
}
