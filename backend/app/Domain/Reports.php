<?php
namespace App\Domain;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;
class Reports {
    public const RECORDED = 'Tercatat';
    public const REVISION_REQUIRED = 'Perlu revisi';

    public static function displayStatus(string $status): string
    {
        return match ($status) {
            'Dikirim', 'Disetujui' => self::RECORDED,
            default => $status,
        };
    }

    public function submit(User $u,array $p,?UploadedFile $file,string $key,?string $reportId=null): array {
        $hash=$file?hash_file('sha256',$file->getRealPath()):null;
        $result = Access::once($u,'report:'.($reportId??'new'),$key,$p+['sha256'=>$hash],function()use($u,$p,$file,$reportId,$hash){
            $type = DB::table('activity_types')->where('id', $p['type_id'])
                ->whereIn('team_id', Access::activityTeams($u, $p['work_date']))->lockForUpdate()->first();
            abort_unless($type, 404);
            $team = $type->team_id;
            if ($type->archived_at !== null && $reportId === null) {
                throw ValidationException::withMessages(['type_id' => 'Jenis kegiatan telah diarsipkan. Pilih kegiatan lain untuk laporan baru.']);
            }
            $form=DB::table('forms')->where(['type_id'=>$type->id,'state'=>'published'])->orderByDesc('version')->first();
            abort_unless($form && $form->id===$p['form_version_id'],409,'FORM_VERSION_STALE');
            $payload=Forms::clean(json_decode($form->fields,true),$p['payload'],$file);
            FundingKpi::validateReport($type->id, $payload);
            if ($reportId) {
                $r=DB::table('reports')->where(['id'=>$reportId,'user_id'=>$u->id])->lockForUpdate()->first();abort_unless($r,404);
                abort_unless($r->status===self::REVISION_REQUIRED && $r->version==(int)($p['version']??0) && $r->type_id===$type->id && $r->work_date===$p['work_date'] && $r->client_draft_id===$p['client_draft_id'],409,'Laporan atau versi berubah.');
                $version=$r->version+1;$id=$r->id;
                DB::table('reports')->where('id',$id)->update(['status'=>self::RECORDED,'version'=>$version]);
            } else {
                abort_if(DB::table('reports')->where(['user_id'=>$u->id,'client_draft_id'=>$p['client_draft_id']])->exists(),409,'Draf sudah dikirim. Periksa riwayat.');
                $id=Access::id();$version=1;DB::table('reports')->insert(['id'=>$id,'user_id'=>$u->id,'team_id'=>$team,'type_id'=>$type->id,
                    'work_date'=>$p['work_date'],'client_draft_id'=>$p['client_draft_id'],'version'=>1,'status'=>self::RECORDED]);
            }
            $rev=Access::id();DB::table('revisions')->insert(['id'=>$rev,'report_id'=>$id,'version'=>$version,'form_id'=>$form->id,'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'submitted_at'=>now()]);
            if ($file) {
                $disk=Storage::disk('local'); $tmp=$disk->putFile('staging',$file);
                $fid=Access::id();$path='evidence/'.$fid;
                abort_unless($tmp && hash_file('sha256',$disk->path($tmp))===$hash && $disk->move($tmp,$path),500,'Gagal menyimpan bukti.');
                DB::table('attachments')->insert(['id'=>$fid,'revision_id'=>$rev,'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'checksum'=>$hash,'capture'=>$this->capture($p['capture']??null)]);
            }
            Access::audit($u,'Kirim laporan',$id);return ['id'=>$id,'version'=>$version,'status'=>self::RECORDED];
        });
        $result['status'] = self::displayStatus($result['status']);
        return $result;
    }

    private function capture(?array $value): ?string
    {
        if (!$value || !isset($value['source'])) return null;
        $capture=['source'=>$value['source']];
        if ($capture['source']==='camera') {
            $time=CarbonImmutable::parse($value['captured_at'],'UTC')->utc();
            $capture['captured_at']=$time->toIso8601String();
            if (isset($value['lat'],$value['lon'],$value['accuracy'],$value['fix_at'])) {
                $fix=CarbonImmutable::parse($value['fix_at'],'UTC')->utc();
                if (abs($fix->getTimestamp()-$time->getTimestamp())<=30) {
                    foreach (['lat','lon','accuracy'] as $k) $capture[$k]=(float)$value[$k];
                    $capture['fix_at']=$fix->toIso8601String();
                }
            }
        }
        return json_encode($capture,JSON_THROW_ON_ERROR);
    }

    public function detail(User $u,string $id,bool $personal=false): array {
        $query = DB::table('reports');
        $scope = $personal ? $query->where('user_id', $u->id) : Access::scope($query, $u);
        $r=$scope->where('id',$id)->first();abort_unless($r,404);
        $r->label=DB::table('activity_types')->where('id',$r->type_id)->value('label');
        $revisions=DB::table('revisions as r')->join('forms as f','f.id','=','r.form_id')->leftJoin('attachments as a','a.revision_id','=','r.id')
            ->leftJoin('reviews as v','v.revision_id','=','r.id')->where('r.report_id',$id)->orderByDesc('r.version')
            ->get(['r.*','f.fields','a.id as file_id','a.mime','a.capture','v.note','v.decision','v.reviewed_at','v.reviewer_id']);
        foreach($revisions as $v){$v->fields=json_decode($v->fields,true);$v->payload=json_decode($v->payload,true);$v->capture=$v->capture===null?null:json_decode($v->capture,true);}
        $r->status = self::displayStatus($r->status);
        return (array)$r+['revisions'=>$revisions];
    }
    public function file(User $u,string $id,bool $inline=false,bool $personal=false) {
        $q=DB::table('attachments as a')->join('revisions as v','v.id','=','a.revision_id')->join('reports as r','r.id','=','v.report_id');
        $scope = $personal ? $q->where('r.user_id', $u->id) : Access::scope($q,$u,'r.');
        $a=$scope->where('a.id',$id)->first(['a.*']);abort_unless($a,404);
        $ext=match($a->mime){'application/pdf'=>'pdf','image/png'=>'png',default=>'jpg'};
        $disk=Storage::disk('local');
        $headers=['Content-Type'=>$a->mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'];
        $name='bukti-'.$id.'.'.$ext;
        if($inline) {
            abort_unless(in_array($a->mime,['image/jpeg','image/png'],true),404);
            return $disk->response($a->path,$name,$headers);
        }
        return $disk->download($a->path,$name,$headers);
    }
}
