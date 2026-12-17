<?php
namespace App\Filament\Pages;
use App\Domain\{Access,AttendanceMatrix,AttendanceReports,Inventory,KpiBoard,KpiPlan,KpiTargets,KpiYear,Reports,Shift,TeamKpi};
use App\Http\Input;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\{Collection,Facades\DB};
class Workspace extends Page {
    protected string $view='panel.workspace';
    protected static ?string $slug='ringkasan';
    protected static ?string $title='Monitoring petugas';
    public function getHeading(): string { return ''; }

    private const OPERATIONS = [
        'ringkasan'=>'Ringkasan','istirahat'=>'Istirahat','kegiatan'=>'Kegiatan','kpi'=>'KPI','atk'=>'ATK',
    ];
    private const CONFIGURATION = [
        'jenis'=>'Jenis Kegiatan','formulir'=>'Editor Formulir',
    ];
    private const ADMINISTRATION = ['akun'=>'Manajemen Akun','tim'=>'Manajemen Tim','pengaturan-kpi'=>'Pengaturan KPI'];
    private const ICONS = [
        'ringkasan'=>'heroicon-o-squares-2x2','istirahat'=>'heroicon-o-clock','atk'=>'heroicon-o-archive-box',
        'kegiatan'=>'heroicon-o-clipboard-document-list',
        'akun'=>'heroicon-o-users','tim'=>'heroicon-o-user-group','pengaturan-kpi'=>'heroicon-o-adjustments-horizontal',
    ];
    private const ROLES = ['admin'=>'Admin','kepala'=>'Kepala Tim','manajemen'=>'Manajemen','petugas'=>'Petugas'];

    protected function getViewData(): array {
        $u=auth()->user();
        abort_unless(Access::canViewOperations($u),403);
        $admin=$u->hasRole('admin');
        $lead=!$admin && $u->hasRole('kepala');
        $r=request();
        $tabs=self::OPERATIONS+($admin ? self::ADMINISTRATION+self::CONFIGURATION : []);
        $tab=$r->query('tab','ringkasan');
        if ($tab==='presensi') $tab='istirahat';
        if ($admin && $tab==='pengaturan') {
            $tab=$r->filled('type') ? 'formulir' : 'akun';
        }
        abort_unless(is_string($tab) && isset($tabs[$tab]),404);
        $administration=array_key_exists($tab,self::ADMINISTRATION+self::CONFIGURATION);
        $f = $tab === 'istirahat' ? Input::breakPeriod($r) : Input::period($r) + ['weekdays'=>$r->boolean('weekdays', true)];
        $teams=DB::table('teams')->when($lead,fn($q)=>$q->whereIn('id',Access::teams($u)))->orderBy('name')->get();
        $types=DB::table('activity_types')->whereIn('team_id',$teams->pluck('id'))->orderBy('label')->get();
        $workspaceUrl=url('/panel/ringkasan');
        $initials=fn($name)=>mb_strtoupper(collect(preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY))
            ->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode(''));
        $role=$admin ? 'Administrator' : ($lead ? 'Kepala tim' : 'Manajemen');
        [$heading,$intro]=match($tab){
            'ringkasan'=>['Ringkasan operasional','Pantau istirahat dan kegiatan petugas sesuai tim dan periode.'],
            'atk'=>$admin ? ['Pengelolaan ATK','Kelola stok barang dan putuskan pengajuan ATK.'] : ['Pengajuan ATK','Ajukan barang ATK dan lihat status pengajuan Anda.'],
            'istirahat'=>['Istirahat petugas','Lihat jam mulai, selesai, dan durasi istirahat beserta rekap Excel.'],
            'kegiatan'=>['Laporan kegiatan','Lihat laporan yang dikirim petugas beserta bukti kegiatan.'],
            'akun'=>['Manajemen Akun','Atur peran, penugasan tim, dan password akun petugas serta pengguna web.'],
            'tim'=>['Manajemen Tim','Buat tim baru dan lihat penugasan kepala tim serta petugas.'],
            'kpi'=>['Pencapaian KPI', 'Pantau target dan realisasi bulanan per tim.'],
            'pengaturan-kpi'=>['Pengaturan KPI', 'Aktifkan KPI, pilih indikator, dan atur target petugas per tim dan bulan.'],
            'jenis'=>['Jenis Kegiatan','Kelola kategori laporan per tim dan formulir yang diisi petugas.'],
            'formulir'=>['Editor Formulir','Susun kolom laporan, coba hasilnya, lalu terbitkan versi untuk petugas.'],
        };
        $icons=self::ICONS;
        $operations=self::OPERATIONS;
        $adminPages=self::ADMINISTRATION;
        $configPages=self::CONFIGURATION;
        $operationalUrls=[];
        foreach ($operations as $key=>$label) {
            if ($key === 'kpi') {
                $operationalUrls[$key] = $workspaceUrl.'?'.http_build_query(array_filter([
                    'tab' => 'kpi', 'team_id' => $f['team_id'], 'month' => $r->query('month'),
                ]));
                continue;
            }
            $useWeekDefault=$key==='istirahat' && $tab!=='istirahat';
            $filters=($administration || $key==='atk' || $tab==='atk') ? [] : ($useWeekDefault ? array_intersect_key($f,['team_id'=>true,'user_id'=>true]) : $f);
            $operationalUrls[$key]=$workspaceUrl.'?'.http_build_query(['tab'=>$key]+$filters);
        }

        $data=compact('u','admin','lead','tabs','tab','f','teams','types','workspaceUrl','initials','role','heading','intro',
            'icons','operations','adminPages','configPages','operationalUrls','administration');
        if (in_array($tab, ['kpi', 'pengaturan-kpi'], true)) {
            return $data + $this->kpiData($r, $teams, $u, $tab === 'pengaturan-kpi');
        }
        if ($tab==='atk') {
            return $data+($admin ? $this->adminInventory($r,$u) : $this->inventoryData($r,$u));
        }
        if ($administration) {
            return $data+$this->administrationData($r,$data);
        }
        $staff=User::role('petugas')->when($lead,fn($q)=>$q->whereIn('id',DB::table('assignments')->whereIn('team_id',Access::teams($u))->select('user_id')))->orderBy('name')->get();
        $data['staff']=$staff;
        $q=fn($table)=>Access::forPeriod(Access::scope(DB::table($table),$u),$f);
        if ($tab === 'ringkasan') {
            $rests=Access::forPeriod(Access::scope(DB::table('sessions_work as s'),$u,'s.'),$f,'s.')
                ->join('attendance_breaks as b','b.session_id','=','s.id');
            $sessionsByTeam = (clone $rests)->groupBy('s.team_id')->selectRaw('s.team_id, COUNT(*) AS total')->pluck('total','team_id');
            $closedByTeam = (clone $rests)->whereNotNull('b.ended_at')->groupBy('s.team_id')
                ->selectRaw('s.team_id, COUNT(*) AS total')->pluck('total','team_id');
            $needsReview = (clone $rests)->where('s.work_date','<',Access::today())->whereNull('b.ended_at')->count();
            $recorded = $q('reports')->where('status', '<>', Reports::REVISION_REQUIRED)->count();

            $data['overviewStats'] = [
                ['heroicon-o-users', 'Sesi istirahat', $sessionsByTeam->sum(), 'Jumlah sesi mulai istirahat'],
                ['heroicon-o-shield-check', 'Selesai istirahat', $closedByTeam->sum(), 'Sesi dengan waktu selesai tercatat'],
                ['heroicon-o-document-check', 'Laporan tercatat', $recorded, 'Dalam periode dan tim yang dipilih'],
                ['heroicon-o-exclamation-circle', 'Perlu diperiksa', $needsReview, 'Sesi hari sebelumnya yang belum lengkap'],
            ];
            $data['overviewTeams'] = $teams
                ->filter(fn ($team) => !$f['team_id'] || $f['team_id'] == $team->id)
                ->map(fn ($team) => [
                    'name' => $team->name,
                    'total' => (int) $sessionsByTeam->get($team->id, 0),
                    'closed' => (int) $closedByTeam->get($team->id, 0),
                ]);
        }
        if (in_array($tab, ['ringkasan', 'kegiatan'], true)) {
            $data['reports'] = $q('reports')->orderByDesc('id')
                ->paginate($tab === 'ringkasan' ? 5 : 25, ['*'], 'reports_page')
                ->appends($r->except('report_status'))
                ->through(function (object $report): object {
                    $report->status = Reports::displayStatus($report->status);
                    return $report;
                });
            $data['detail'] = $r->filled('report') ? app(Reports::class)->detail($u, $r->query('report')) : null;
            $data['proofByReport'] = DB::table('revisions as v')
                ->join('reports as r', fn ($join) => $join->on('r.id', '=', 'v.report_id')->on('r.version', '=', 'v.version'))
                ->join('attachments as a', 'a.revision_id', '=', 'v.id')
                ->whereIn('v.report_id', $data['reports']->getCollection()->pluck('id'))
                ->get(['v.report_id', 'a.mime', 'a.capture'])
                ->mapWithKeys(fn ($proof) => [$proof->report_id => $this->proofType($proof)]);
            if ($tab === 'ringkasan') {
                $data['overviewProofCounts'] = $data['proofByReport']->countBy();
            }
        }
        if ($tab === 'istirahat') {
            $selected = $r->validate(['break_session' => 'nullable|ulid'])['break_session'] ?? null;
            $recap = app(AttendanceReports::class)->load($u, $f);
            $groups = collect($recap['groups']);
            $page = LengthAwarePaginator::resolveCurrentPage('breaks_page');
            $data['breakRows'] = new LengthAwarePaginator($groups->forPage($page, 25), $groups->count(), 25, $page, [
                'path' => $r->url(), 'pageName' => 'breaks_page', 'query' => ['tab' => 'istirahat'] + $f,
            ]);
            $data['staff'] = DB::table('assignments as a')->join('users as u', 'u.id', '=', 'a.user_id')
                ->where('a.assignment_role', 'petugas')
                ->when($lead, fn ($query) => $query->whereIn('a.team_id', $teams->pluck('id')))
                ->when($f['team_id'], fn ($query) => $query->where('a.team_id', $f['team_id']))
                ->where('a.starts_on', '<=', $f['to'])
                ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $f['from']))
                ->orderBy('u.name')->distinct()->get(['u.id', 'u.name']);
            $data['breakDetail'] = $selected ? ($recap['breaks'][$selected] ?? null) : null;
            abort_if($selected && !$data['breakDetail'], 404);
            $data['breakTotals'] = $recap['totals'];
            $data['breakOfficers'] = $recap['officers'];
            $data['breakStatuses'] = AttendanceMatrix::STATUSES;
            $data['corrections'] = $q('corrections')->whereIn('action', Shift::BREAK_ACTIONS)
                ->orderByDesc('created_at')->paginate(25, ['*'], 'cor_page')->withQueryString();
        }
        return $data;
    }

    private function adminInventory(Request $request, User $user): array
    {
        $inventory=app(Inventory::class);
        $filters=$request->validate([
            'atk_view'=>'nullable|in:persediaan,pengajuan,mutasi','atk_status'=>'nullable|in:Menunggu,Disetujui,Ditolak',
            'atk_q'=>'nullable|string|max:80','atk_stock'=>'nullable|in:available,empty','atk_move'=>'nullable|in:in,out',
            'atk_drawer'=>'nullable|in:new,restock,request,item,export','atk_id'=>'nullable|string|max:26',
        ]);
        $view=$filters['atk_view']??'persediaan';
        $drawer=$filters['atk_drawer']??null;
        $id=$filters['atk_id']??null;
        $status=$filters['atk_status']??($request->has('atk_status')?'':Inventory::PENDING);
        $search=trim($filters['atk_q']??'');
        $condition=$filters['atk_stock']??'';
        $direction=$filters['atk_move']??'';
        $stats=[
            'items'=>$inventory->items()->count(),
            'empty'=>$inventory->items()->where('stock',0)->count(),
            'waiting'=>$inventory->requests($user)->where('r.status',Inventory::PENDING)->count(),
        ];
        $lookup=fn($query,$prefix='')=>$query->when($search!=='',fn($q)=>$q->where(fn($inner)=>
            $inner->where($prefix.'name','like','%'.$search.'%')->orWhere($prefix.'code','like','%'.$search.'%')));
        $rows=match($view){
            'persediaan'=>$lookup($inventory->items())
                ->when($condition!=='',fn($q)=>$condition==='empty'?$q->where('stock',0):$q->where('stock','>',0))->paginate(20),
            'pengajuan'=>$inventory->requests($user)->when($status!=='',fn($q)=>$q->where('r.status',$status))->paginate(20),
            'mutasi'=>$lookup(DB::table('atk_movements as m')->join('atk_items as i','i.id','=','m.item_id')
                ->join('users as u','u.id','=','m.user_id'),'i.')
                ->when($direction!=='',fn($q)=>$q->where('m.delta',$direction==='in'?'>':'<',0))
                ->orderByDesc('m.created_at')->orderByDesc('m.id')->paginate(20,['m.*','i.code','i.name','i.unit','u.name as actor']),
        };
        $rows->appends($request->except(['atk_drawer','atk_id']));
        if ($view==='pengajuan') $rows->setCollection(collect($inventory->attachItems($rows->items())));
        $record=null;
        if (in_array($drawer,['restock','item'],true)) {
            abort_unless($id!==null && ctype_digit($id),404);
            $record=$inventory->items()->where('id',(int)$id)->first();
            abort_unless($record,404);
        } elseif ($drawer==='request') {
            $requestRow=$inventory->requests($user)->where('r.id',$id)->first();
            abort_unless($requestRow,404);
            $record=$inventory->attachItems([$requestRow])[0];
        }
        return ['atkAdmin'=>compact('view','drawer','record','status','search','condition','direction','stats','rows')];
    }

    private function inventoryData(Request $request, User $user): array
    {
        $inventory=app(Inventory::class);
        $atkStatus=$request->query('atk_status','');
        $statuses=[Inventory::PENDING,Inventory::APPROVED,Inventory::REJECTED];
        abort_unless(is_string($atkStatus) && in_array($atkStatus,['', ...$statuses],true),404);
        $atkRequests=$inventory->requests($user)->when($atkStatus!=='',fn($query)=>$query->where('r.status',$atkStatus))
            ->paginate(20,['*'],'atk_page')->withQueryString();
        $atkRequests->setCollection(collect($inventory->attachItems($atkRequests->items())));
        $atkItems=$inventory->items()->where('active',true)->get(['id','code','name','unit','stock','category']);
        $oldItems=old('items',[]);
        $requestRows=is_array($oldItems) ? array_slice(array_values(array_filter($oldItems,'is_array')),0,Inventory::REQUEST_LIMIT) : [];
        if (!$requestRows) $requestRows=[[]];
        $requestKey=old('client_key',(string)\Illuminate\Support\Str::uuid());
        return compact('atkStatus','statuses','atkRequests','atkItems','requestRows','requestKey');
    }

    private function kpiData(Request $request, Collection $teams, User $viewer, bool $settings): array
    {
        $filters = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'team_id' => 'nullable|integer',
            'period_view' => 'nullable|in:month,year', 'year' => 'nullable|integer|min:1900|max:9999',
        ]);
        $kpiMonth = $filters['month'] ?? substr(Access::today(), 0, 7);
        $year = (int) ($filters['year'] ?? substr($kpiMonth, 0, 4));
        $annualView = !$settings && ($filters['period_view'] ?? null) === 'year';
        if (isset($filters['team_id'])) {
            $team = $teams->firstWhere('id', $filters['team_id']);
            abort_unless($team, 404);
        } else {
            $active = DB::table('kpi_periods')->where('month', '<=', ($annualView ? $year.'-12' : $kpiMonth).'-01')
                ->whereIn('team_id', $teams->pluck('id'))->orderByDesc('month')->get()
                ->unique('team_id')->firstWhere('enabled', true)?->team_id;
            $team = $teams->firstWhere('id', $active) ?? $teams->first();
        }
        $data = compact('kpiMonth', 'team', 'annualView', 'year');
        if (!$team) {
            return $data;
        }

        $kpi = app(TeamKpi::class);
        $plans = app(KpiPlan::class);
        $members = $annualView ? $kpi->yearRoster($team->id, $year) : $kpi->roster($team->id, $kpiMonth);
        if (!$settings) {
            $filter = $request->validate([
                'metric' => ['nullable', 'regex:/^(dpk|[0-9]+)$/D'], 'officer' => 'nullable|integer|min:1',
                'chart' => 'nullable|string|max:26', 'chart2' => 'nullable|string|max:26',
                'person' => 'nullable|integer|min:1', 'source_page' => 'nullable|integer|min:1|max:100000',
            ]);
            $person = isset($filter['person']) && $members->contains('id', $filter['person']) ? (int) $filter['person'] : null;
            $source = !$annualView && isset($filter['metric']) ? $kpi->sources(
                $viewer, $team->id, $kpiMonth, (string) $filter['metric'],
                isset($filter['officer']) ? (int) $filter['officer'] : $person, (int) ($filter['source_page'] ?? 1),
            ) : null;
            $scoreboard = $annualView ? app(KpiYear::class)->summary($viewer, $team->id, $year, $person)
                : $kpi->summary($viewer, $team->id, $kpiMonth, $person);
            $published = collect($scoreboard['metrics']);
            $roles = KpiBoard::roles($published);
            $funding = mb_strtolower(trim($team->name)) === 'pdm';
            $chart = $published->firstWhere('id', $filter['chart'] ?? '') ?? $roles->get($funding ? 'tabungan' : 'disbursement')
                ?? $scoreboard['rank_metric'] ?? $published->first();
            $other = $published->first(fn ($metric) => $metric['id'] !== ($chart['id'] ?? null));
            $comparison = $request->has('chart2') ? $published->firstWhere('id', $filter['chart2'] ?? '')
                : ($published->count() === 2 ? $other : ($funding ? $roles->get('deposito') : null));
            $secondary = $comparison && $comparison['id'] !== ($chart['id'] ?? null) ? $comparison : null;
            $cards = KpiBoard::cards($published, $roles, $funding);
            $ranked = $funding ? KpiBoard::ranked($scoreboard['rows'], $roles->get('dpk')['id'] ?? $chart['id'] ?? null)
                : $scoreboard['rows'];
            $detail = isset($filter['chart']);
            $points = !$annualView && $chart ? $kpi->trend($viewer, $team->id, $kpiMonth, (string) $chart['id'], $person) : [];
            $coverage = $published->mapWithKeys(fn ($metric) => [$metric['id'] => KpiBoard::coverage($scoreboard['rows'], $metric['id'])]);
            $comparisonChosen = $request->has('chart2');
            return $data + compact('source', 'scoreboard', 'chart', 'secondary', 'comparisonChosen', 'cards', 'coverage', 'roles', 'funding', 'ranked',
                'detail', 'points', 'members', 'person');
        }

        $selection = $request->validate([
            'mode' => 'nullable|in:add,edit,target,import,archive,remove', 'key' => 'nullable|ulid',
            'target_kind' => 'nullable|in:month,fixed,annual', 'target_user' => 'nullable|integer|min:1',
            'edit_start' => 'nullable|date_format:Y-m',
        ]);
        $mode = $selection['mode'] ?? null;
        $period = $plans->effective($team->id, $kpiMonth);
        $metrics = $plans->rules($period);
        $focus = isset($selection['key']) ? $metrics->firstWhere('metric_key', $selection['key']) : null;
        abort_if(in_array($mode, ['edit', 'target', 'import', 'remove'], true) && (!$focus || $focus->retired), 404);
        $matchingForms = $plans->forms($team->id, $focus?->activity_type_id);
        $mappingFlags = $metrics->mapWithKeys(fn ($metric) => [$metric->id => $plans->mappingValid($matchingForms, $metric)]);
        $activeIds = $period?->enabled ? $plans->active($metrics)->pluck('id') : collect();

        $targetData = [];
        if ($mode === 'target' && $focus->method !== 'combined') {
            $targetData = $this->targetData($plans, $kpi, $period, $focus, $members, $kpiMonth, $selection);
        }
        return $data + compact('period', 'metrics', 'members', 'matchingForms', 'mode', 'focus', 'mappingFlags', 'activeIds', 'targetData');
    }

    private function targetData(KpiPlan $plans, TeamKpi $kpi, object $period, object $focus, Collection $members, string $month, array $selection): array
    {
        $service = app(KpiTargets::class);
        $team = (int) $period->team_id;
        $year = (int) $month;
        $kind = $selection['target_kind'] ?? 'month';
        $people = $kind === 'annual' ? $kpi->yearRoster($team, $year) : $members;
        $person = $people->firstWhere('id', $selection['target_user'] ?? '') ?? $people->first();
        $key = $focus->metric_key;
        $amounts = $service->month($team, $month, $period, collect([$focus]), $members->pluck('id'));
        $exact = $service->exact($period, $month, collect([$focus]), $members->pluck('id'));
        $preview = $person ? $service->preview($team, $year, $focus, $person->id, $plans, $kpi) : null;
        $recurring = $person ? DB::table('kpi_recurring_targets')->where([
            'team_id' => $team, 'metric_key' => $key, 'user_id' => $person->id,
        ])->orderByDesc('starts_on')->get() : collect();
        $start = $selection['edit_start'] ?? $month;
        $fixed = $recurring->firstWhere('starts_on', $start.'-01');
        $allocation = KpiTargets::allocation($preview['direct'] ?? null);

        return compact('people', 'person', 'kind', 'amounts', 'exact', 'preview', 'recurring', 'fixed', 'start', 'year', 'allocation');
    }

    private function administrationData(Request $request,array $data): array {
        $tab=$data['tab'];
        $teamId=$data['f']['team_id'];
        $types=$data['types'];
        if ($tab==='akun') {
            $filters=$request->validate([
                'q'=>'nullable|string|max:100','role'=>'nullable|in:admin,kepala,manajemen,petugas',
                'status'=>'nullable|in:active,inactive','drawer'=>'nullable|in:add,edit,reset','account'=>'nullable|integer',
            ]);
            $search=trim($filters['q']??'');
            $accountRole=$filters['role']??'';
            $accountStatus=$filters['status']??'';
            $account=$request->filled('account') ? User::with('roles')->findOrFail((int)$filters['account']) : null;
            $drawer=$filters['drawer']??($account?'edit':'');
            abort_if(in_array($drawer,['edit','reset'],true) && !$account,404);
            $assignments=$this->currentAssignments();
            $query=User::query()->with('roles')
                ->when($search!=='',fn($q)=>$q->where(function($where)use($search){
                    $pattern='%'.$search.'%';
                    $where->where('name','like',$pattern)->orWhere('username','like',$pattern)->orWhere('email','like',$pattern);
                }))
                ->when($accountRole!=='',fn($q)=>$q->role($accountRole))
                ->when($accountStatus!=='',fn($q)=>$q->where('active',$accountStatus==='active'))
                ->when($teamId,fn($q)=>$q->whereIn('users.id',(clone $assignments)->where('team_id',$teamId)->select('user_id')));
            $accountFilters=array_filter(['q'=>$search,'role'=>$accountRole,'status'=>$accountStatus,'team_id'=>$teamId],fn($value)=>$value!=='' && $value!==null);
            $accounts=$query->orderBy('name')->orderBy('id')->paginate(20,['*'],'accounts_page')->appends(['tab'=>'akun']+$accountFilters);
            if ($accounts->currentPage()>1) $accountFilters['accounts_page']=$accounts->currentPage();
            $assignedByUser=$assignments->whereIn('user_id',$accounts->getCollection()->pluck('id'))->get()->groupBy('user_id');
            $roles=self::ROLES;
            $accountRoleValue=old('role',$account?->getRoleNames()->first()??'petugas');
            $accountTeams=old('teams',$account ? Access::teams($account) : []);
            $ownAccount=$account && $account->id===$data['u']->id;
            $passwordResetEnabled=$drawer==='reset' && $account;
            return compact('accounts','account','accountRole','accountStatus','accountFilters','search','assignedByUser','roles',
                'accountRoleValue','accountTeams','ownAccount','drawer','passwordResetEnabled');
        }
        if ($tab==='tim') {
            $assignments=$this->currentAssignments()
                ->join('users','users.id','=','assignments.user_id')->where('users.active',true)->orderBy('users.name')
                ->get(['assignments.team_id','assignments.assignment_role','users.name']);
            $teamLeads=$assignments->where('assignment_role','kepala')->groupBy('team_id');
            $teamStaffCounts=$assignments->where('assignment_role','petugas')->countBy('team_id');
            $typeCounts=$types->whereNull('archived_at')->countBy('team_id');
            return compact('teamLeads','teamStaffCounts','typeCounts');
        }
        $listedTypes=$types->when($teamId,fn($rows)=>$rows->where('team_id',$teamId));
        if ($tab==='jenis') {
            $filter=$request->validate(['hapus'=>'nullable|ulid','arsip'=>'nullable|boolean']);
            $archiveView=$request->boolean('arsip');
            $listedTypes=$archiveView ? $listedTypes->whereNotNull('archived_at') : $listedTypes->whereNull('archived_at');
            $removal=!$archiveView && isset($filter['hapus']) ? $listedTypes->firstWhere('id',$filter['hapus']) : null;
            $versions=DB::table('forms')->whereIn('type_id',$listedTypes->pluck('id'))->orderByDesc('version')
                ->get(['type_id','version','state'])->groupBy('type_id');
            return compact('listedTypes','versions','archiveView','removal');
        }
        $listedTypes=$listedTypes->whereNull('archived_at');
        $type=$request->input('type');
        abort_unless($type===null || is_string($type),404);
        $activeType=$type ? $listedTypes->firstWhere('id',$type) : $listedTypes->first();
        $selectionUnavailable=$type && !$activeType;
        $archivedType=$selectionUnavailable ? $types->whereNotNull('archived_at')->firstWhere('id',$type) : null;
        $form=$activeType?DB::table('forms')->where('type_id',$activeType->id)->orderByDesc('version')->first():null;
        $publishedVersion=$activeType?DB::table('forms')->where(['type_id'=>$activeType->id,'state'=>'published'])->max('version'):null;
        $savedFields=json_decode($form?->fields??'null',true)??[
            ['key'=>'mulai','label'=>'Waktu mulai','type'=>'time','required'=>true],
            ['key'=>'selesai','label'=>'Waktu selesai','type'=>'time','required'=>true],
        ];
        $sameSubmission=$activeType && old('type_id')===$activeType->id;
        $postedFields=$sameSubmission ? old('fields') : null;
        $fields=is_array($postedFields) && !array_filter($postedFields,fn($field)=>!is_array($field))
            ? $postedFields : $savedFields;
        $baseVersion=$sameSubmission ? old('base_version',$form?->version??0) : ($form?->version??0);
        $baseHash=$sameSubmission ? old('base_hash',hash('sha256',$form?->fields??'')) : hash('sha256',$form?->fields??'');
        return compact('listedTypes','activeType','fields','baseVersion','baseHash','form','publishedVersion','selectionUnavailable','archivedType');
    }

    private function currentAssignments() {
        $today=Access::today();
        return DB::table('assignments')->where('starts_on','<=',$today)
            ->where(fn($q)=>$q->whereNull('ends_on')->orWhere('ends_on','>=',$today));
    }

    private function proofType(object $proof): string
    {
        $capture = $proof->capture === null ? [] : json_decode($proof->capture, true);
        return match ($capture['source'] ?? '') {
            'camera' => isset($capture['lat'], $capture['lon'], $capture['accuracy'])
                ? ($capture['accuracy'] <= 100 ? 'Kamera · GPS' : 'Kamera · GPS lemah')
                : 'Kamera · tanpa GPS',
            'gallery' => 'Galeri',
            'pdf' => 'Dokumen PDF',
            default => $proof->mime === 'application/pdf' ? 'Dokumen PDF' : 'Lampiran lama',
        };
    }
}
