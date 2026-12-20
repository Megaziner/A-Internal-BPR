<?php
namespace App\Domain;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
class Attendance {
    public function view(int $user,string $date): array {
        $s=DB::table('sessions_work')->where(['user_id'=>$user,'work_date'=>$date])->first();
        $events=$s?DB::table('events')->where('session_id',$s->id)->whereIn('action',Shift::BREAK_ACTIONS)->orderBy('effective_at')->orderBy('sequence')->get()->map(fn($v)=>(array)$v)->all():[];
        $v=Shift::calculate($events);
        if (config('monitoring.max_breaks')>0 && $v['break_count']>=config('monitoring.max_breaks')) $v['available']=array_values(array_diff($v['available'],['break_start']));
        foreach($events as &$e) foreach(['recorded_at','original_at','effective_at'] as $k) $e[$k]=CarbonImmutable::parse($e[$k],'UTC')->toIso8601String();
        return $v+['work_date'=>$date,'version'=>(int)($s->version??0),'face_required'=>(bool)config('monitoring.face.required'),'events'=>$events,'needs_review'=>$date<Access::today() && $v['status']==='Istirahat'];
    }
    private function session(User $u,string $date,?int $team): object {
        $q=DB::table('sessions_work')->where(['user_id'=>$u->id,'work_date'=>$date]);
        if (!$q->exists()) DB::table('sessions_work')->insert(['id'=>Access::id(),'user_id'=>$u->id,'team_id'=>$team,'work_date'=>$date,'version'=>0,'state'=>'Belum istirahat']);
        return $q->lockForUpdate()->first();
    }
    private function project(object $session): array {
        $view=$this->view($session->user_id,$session->work_date);
        $breaks=[];$active=null;
        foreach($view['events'] as $event){
            $time=CarbonImmutable::parse($event['effective_at'])->utc()->toDateTimeString();
            if($event['action']==='break_start'){
                $active=$event['id'];$breaks[$active]=['id'=>$active,'session_id'=>$session->id,'end_event_id'=>null,'started_at'=>$time,'ended_at'=>null];
            } elseif($event['action']==='break_end'){
                $breaks[$active]['end_event_id']=$event['id'];$breaks[$active]['ended_at']=$time;$active=null;
            }
        }
        DB::table('attendance_breaks')->where('session_id',$session->id)->delete();
        if($breaks) DB::table('attendance_breaks')->insert(array_values($breaks));
        $changes=['active_break_id'=>$active,'break_seconds'=>$view['break_seconds']];
        $legacy=DB::table('events')->where('session_id',$session->id)->whereIn('action',['clock_in','clock_out'])->exists();
        if (!$legacy) $changes['state']=$view['status'];
        DB::table('sessions_work')->where('id',$session->id)->update($changes);
        return $view;
    }
    public function record(User $u,array $p,string $key,?UploadedFile $photo=null): array {
        abort_unless(in_array($p['action'],Shift::BREAK_ACTIONS,true),422,'Pilih tindakan istirahat.');
        $evidence=BreakEvidence::prepare($p['capture']??[],$photo);
        $fingerprint=$p+['photo_sha256'=>$evidence['sha256']];
        return Access::once($u,'attendance',$key,$fingerprint,function()use($u,$p,$evidence){
            $date=$p['work_date']; $at=now('UTC')->toImmutable();
            abort_unless($date===$at->setTimezone('Asia/Makassar')->toDateString(),409,'Tanggal WITA telah berubah.');
            $s=$this->session($u,$date,Access::attendanceTeam($u,$date)); $v=$this->view($u->id,$date);
            abort_unless((int)$p['attendance_version']==$s->version && in_array($p['action'],$v['available'],true),409,'Status istirahat berubah. Muat ulang.');
            BreakEvidence::checkFresh($evidence,$at,$date);
            $verified=app(FaceRecognition::class)->consume($u,$p);
            $id=Access::id();
            DB::table('events')->insert(['id'=>$id,'session_id'=>$s->id,'sequence'=>1+(int)DB::table('events')->where('session_id',$s->id)->max('sequence'),'action'=>$p['action'],'recorded_at'=>$at,'effective_at'=>$at,'original_at'=>$at,'face_verified_at'=>$verified]);
            BreakEvidence::store($u,$id,$evidence);
            DB::table('sessions_work')->where('id',$s->id)->increment('version');
            Access::audit($u,$p['action'],$s->id);
            return $this->project($s);
        });
    }
    public function correction(User $u,array $p,string $key): array {
        abort_unless(in_array($p['action'],Shift::BREAK_ACTIONS,true),422,'Pilih koreksi istirahat.');
        return Access::once($u,'correction',$key,$p,function()use($u,$p){
            $date=$p['work_date']; $event=null;
            if (!empty($p['event_id'])) {
                $event=DB::table('events as e')->join('sessions_work as s','s.id','=','e.session_id')->where('e.id',$p['event_id'])
                    ->where(['s.user_id'=>$u->id,'s.work_date'=>$date,'e.action'=>$p['action']])->select('e.*','s.team_id')->first();
                abort_unless($event,404);
            }
            $at=CarbonImmutable::parse($date.' '.$p['time'],'Asia/Makassar')->utc();
            abort_if($at->isFuture(),422,'Jam usulan melewati waktu sekarang.');
            $session = $event ?? DB::table('sessions_work')->where(['user_id'=>$u->id,'work_date'=>$date])->first();
            $team = $session ? $session->team_id : Access::attendanceTeam($u, $date);
            $id=Access::id(); DB::table('corrections')->insert(['id'=>$id,'user_id'=>$u->id,'team_id'=>$team,'work_date'=>$date,
                'event_id'=>$event?->id,'previous_at'=>$event?->effective_at,'proposed_at'=>$at,'action'=>$p['action'],'reason'=>$p['reason'],'status'=>'Dikirim','created_at'=>now()]);
            Access::audit($u,'Koreksi diajukan',$id); return ['id'=>$id,'status'=>'Dikirim'];
        });
    }
    public function decide(User $reviewer,string $id,bool $approve,string $note): void {
        DB::transaction(function()use($reviewer,$id,$approve,$note){
            $c=DB::table('corrections')->where('id',$id)->lockForUpdate()->first(); abort_unless($c && in_array($c->action,Shift::BREAK_ACTIONS,true),404);
            Gate::forUser($reviewer)->authorize('review-record',$c); abort_unless($c->status==='Dikirim',409);
            $u=User::lockForUpdate()->findOrFail($c->user_id);
            if ($approve){
                $s=$this->session($u,$c->work_date,$c->team_id);
                if ($c->event_id) {
                    $event=DB::table('events')->where('id',$c->event_id)->first();
                    abort_unless($event && $event->effective_at===$c->previous_at,409,'Jam sudah dikoreksi. Ajukan ulang.');
                    DB::table('events')->where('id',$event->id)->update(['effective_at'=>$c->proposed_at]);
                } else {
                    $eventId=Access::id();
                    DB::table('events')->insert(['id'=>$eventId,'session_id'=>$s->id,'sequence'=>1+(int)DB::table('events')->where('session_id',$s->id)->max('sequence'),'action'=>$c->action,'recorded_at'=>now(),'original_at'=>$c->proposed_at,'effective_at'=>$c->proposed_at]);
                    DB::table('corrections')->where('id',$id)->update(['event_id'=>$eventId]);
                }
                try {$this->project($s);} catch (\DomainException $e){abort(422,$e->getMessage());}
                DB::table('sessions_work')->where('id',$s->id)->increment('version');
            }
            DB::table('corrections')->where('id',$id)->update(['status'=>$approve?'Disetujui':'Ditolak','reviewer_id'=>$reviewer->id,'note'=>$note,'reviewed_at'=>now()]);
            Access::audit($reviewer,'Keputusan koreksi',$id);
        },3);
    }
}
