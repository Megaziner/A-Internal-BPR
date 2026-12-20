<?php
namespace App\Http;
use App\Domain\{Access,Attendance,Forms,Reports,Shift,TeamKpi};
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,RateLimiter};
use Illuminate\Validation\ValidationException;
class MobileController {
    public function login(Request $r) {
        $p=$r->validate(['username'=>'required|string|max:120','password'=>'required|string|max:200','device'=>'required|string|max:100']);
        $key='login:'.hash('sha256',$r->ip().'|'.strtolower($p['username']));abort_if(RateLimiter::tooManyAttempts($key,5),429,'Tunggu sebelum mencoba lagi.');
        $u=User::where('username',$p['username'])->first();
        if(!Access::canRecordBreak($u) || !Hash::check($p['password'],$u->password)){
            RateLimiter::hit($key,60);abort(401,'Nama pengguna atau sandi tidak sesuai.');
        }
        RateLimiter::clear($key);
        $profile = $this->profile($u);
        $token=$u->createToken($p['device'],['mobile'],now()->addDays(config('monitoring.token_days')));
        return ['token'=>$token->plainTextToken,'user'=>$profile];
    }
    public function me(Request $r) {
        return $this->profile($r->user());
    }
    private function profile(User $user): array
    {
        $team = Access::attendanceTeam($user, Access::today());
        return ['id'=>$user->id, 'name'=>$user->name, 'team_id'=>$team,
            'team'=>$team === null ? 'Lintas Tim' : DB::table('teams')->where('id', $team)->value('name')];
    }
    public function fieldClock(): \Illuminate\Http\JsonResponse
    {
        return response()->json(['utc'=>now('UTC')->toISOString()])
            ->header('Cache-Control', 'private, no-store');
    }
    public function today(Request $r,Attendance $a){return $a->view($r->user()->id,Access::today());}
    public function home(Request $r, Attendance $attendance, TeamKpi $kpi): array
    {
        $user = $this->me($r);
        $month = substr(Access::today(), 0, 7);

        return ['user' => $user, 'attendance' => $this->today($r, $attendance),
            'kpi' => $r->user()->hasRole('petugas') ? $kpi->personal($r->user(), $user['team_id'], $month) : null];
    }
    public function event(Request $r,Attendance $a){
        if (is_string($r->input('capture'))) {
            $r->merge(['capture'=>json_decode($r->input('capture'), true)]);
        }
        $p=$r->validate(['action'=>'required|in:break_start,break_end','work_date'=>'required|date_format:Y-m-d',
            'attendance_version'=>'required|integer|min:0','face_grant'=>'nullable|string|size:64','capture'=>'nullable|array',
            'photo'=>'nullable|file',
        ]);
        unset($p['photo']);
        return $a->record($r->user(),$p,$r->header('Idempotency-Key',''),$r->file('photo'));
    }
    public function history(Request $r,Attendance $a){
        $f=Input::period($r);$q=DB::table('sessions_work')->where('user_id',$r->user()->id)
            ->whereExists(fn($query)=>$query->selectRaw('1')->from('attendance_breaks')->whereColumn('session_id','sessions_work.id'))
            ->orderByDesc('work_date');
        $page=Input::page(Access::forPeriod($q,$f),$r);$page['data']=array_map(fn($s)=>$a->view($s->user_id,$s->work_date),$page['data']);return $page;
    }
    public function corrections(Request $r,Attendance $a){
        if($r->isMethod('get'))return Input::page(DB::table('corrections')->where('user_id',$r->user()->id)->whereIn('action',Shift::BREAK_ACTIONS)->orderByDesc('created_at'),$r);
        $p=$r->validate(['work_date'=>'required|date_format:Y-m-d','action'=>'required|in:break_start,break_end','event_id'=>'nullable|ulid','time'=>'required|date_format:H:i','reason'=>'required|string|min:3|max:1000']);
        return $a->correction($r->user(),$p,$r->header('Idempotency-Key',''));
    }
    public function types(Request $r){
        $teams = Access::activityTeams($r->user(), Access::today());
        return ['data'=>DB::table('activity_types as t')->whereIn('team_id', $teams)
            ->whereNull('t.archived_at')
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('forms')->whereColumn('type_id','t.id')->where('state','published'))->orderBy('label')->get(['id','label'])];
    }
    public function form(Request $r,string $id,bool $newReport=false){
        $t=DB::table('activity_types')->where('id', $id)->whereIn('team_id', Access::activityTeams($r->user(), Access::today()))->first();abort_unless($t,404);
        if ($t->archived_at !== null) {
            abort_if($newReport || !DB::table('reports')->where([
                'type_id'=>$id,'user_id'=>$r->user()->id,'team_id'=>$t->team_id,'status'=>Reports::REVISION_REQUIRED,
            ])->exists(),404);
        }
        $v=DB::table('forms')->where(['type_id'=>$id,'state'=>'published'])->orderByDesc('version')->first();abort_unless($v,404);
        return Forms::publicForm($t,$v);
    }
    public function listReports(Request $r){
        $q=DB::table('reports as r')->join('activity_types as t','t.id','=','r.type_id')->where('r.user_id',$r->user()->id)->select('r.*','t.label')->orderByDesc('r.id');
        if($r->filled('from') || $r->filled('to'))Access::forPeriod($q,Input::period($r),'r.');
        $page = Input::page($q, $r);
        foreach ($page['data'] as $report) {
            $report->status = Reports::displayStatus($report->status);
        }
        return $page;
    }
    public function report(Request $r,string $id,Reports $s){return $s->detail($r->user(),$id, personal: true);}
    public function submit(Request $r,Reports $s,?string $id=null){
        if(is_string($r->input('payload')))$r->merge(['payload'=>json_decode($r->input('payload'),true)]);
        if(is_string($r->input('capture'))) {
            $capture=json_decode($r->input('capture'),true);
            if (!is_array($capture)) throw ValidationException::withMessages(['capture'=>'Metadata foto gagal dibaca.']);
            $r->merge(['capture'=>$capture]);
        }
        $p=$r->validate(['client_draft_id'=>'required|uuid','work_date'=>'required|date_format:Y-m-d|before_or_equal:'.Access::today(),'type_id'=>'required|ulid','form_version_id'=>'required|ulid','payload'=>'required|array','version'=>'nullable|integer|min:1',
            'capture'=>'nullable|array:source,captured_at,lat,lon,accuracy,fix_at',
            'capture.source'=>'required_with:capture|in:camera,gallery,pdf',
            'capture.captured_at'=>'required_if:capture.source,camera|nullable|date',
            'capture.lat'=>'nullable|numeric|between:-90,90','capture.lon'=>'nullable|numeric|between:-180,180',
            'capture.accuracy'=>'nullable|numeric|gt:0|max:100000','capture.fix_at'=>'nullable|date',
        ]);
        return $s->submit($r->user(),$p,$r->file('evidence'),$r->header('Idempotency-Key',''),$id);
    }
    public function file(Request $r,string $id,Reports $s){return $s->file($r->user(),$id, personal: true);}
}
