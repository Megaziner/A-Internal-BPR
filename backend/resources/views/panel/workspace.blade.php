<x-filament-panels::page>
    <link rel="stylesheet" href="{{ asset('css/bpr-workspace-layout.css') }}">
@if($admin)
    <link rel="stylesheet" href="{{ asset('css/bpr-administrasi.css') }}">
    <script src="{{ asset('js/bpr-administrasi.js') }}" defer></script>
@endif
@if($tab==='atk'&&!$admin)
    <link rel="stylesheet" href="{{ asset('css/bpr-atk.css') }}">
    <script src="{{ asset('js/bpr-atk.js') }}" defer></script>
@endif
<link rel="stylesheet" href="{{ asset('css/bpr-dashboard.css').'?v=0.10.0' }}">
@if(in_array($tab, ['kpi', 'pengaturan-kpi'], true))
    <link rel="stylesheet" href="{{ asset('css/bpr-kpi.css').'?v=0.12.0' }}">
@endif
@if($tab==='atk'&&$admin)
    <link rel="stylesheet" href="{{ asset('css/bpr-atk-admin.css') }}">
    <script src="{{ asset('js/bpr-atk-admin.js') }}" defer></script>
@endif
<div @class(['bpr-workspace','atk-admin-layout'=>$tab==='atk'&&$admin])>
    <a class="skip" href="#bpr-content">Lewati ke isi</a>
    <aside class="sidebar" aria-label="Navigasi dashboard">
        <a class="brand" href="{{ $workspaceUrl }}">
            <span class="brand-mark"><img src="{{ asset('images/bpr-dashboard-brand.webp') }}" alt="" width="34" height="32"></span>
            <span><strong>Bank Kotabaru</strong><small>Monitoring Petugas</small></span>
        </a>
        <nav class="navigation" aria-label="Menu utama">
            @if($admin)<p class="bpr-nav-heading">Operasional</p>@endif
            @foreach($operations as $key => $label)
                <a class="nav-link" href="{{ $operationalUrls[$key] }}" @if($tab === $key) aria-current="page" @endif>
                    @if($key === 'kpi')
                        <x-filament::icon icon="heroicon-o-chart-bar" class="bpr-icon" />
                    @else
                    <span class="ico glyph-{{ ['ringkasan'=>'layout-grid','istirahat'=>'clock-3','kegiatan'=>'clipboard-list','atk'=>'package'][$key] }}" aria-hidden="true"></span>
                    @endif
                    <span>{{ $label }}</span>
                </a>
            @endforeach
            @if($admin)
                <p class="bpr-nav-heading">Administrasi</p>
                @foreach($adminPages as $key=>$label)
                    <a class="nav-link" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif>
                        <x-filament::icon :icon="$icons[$key]" class="bpr-icon" />
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
                <details class="bpr-nav-group" @if(isset($configPages[$tab])) open @endif>
                    <summary><x-filament::icon icon="heroicon-o-cog-6-tooth" class="bpr-icon" /><span>Pengaturan Kegiatan</span></summary>
                    <div>
                        @foreach($configPages as $key=>$label)
                            <a class="nav-link" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </div>
                </details>
            @endif
        </nav>
        <div class="sidebar-end"><span class="demo-dot" aria-hidden="true"></span>{{ $role }}</div>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <div class="crumb"><span>Monitoring Petugas</span><span class="slash" aria-hidden="true">/</span><strong>{{ $tabs[$tab] }}</strong></div>
            <div class="top-end">
                <span class="zone"><span class="ico glyph-clock-3" style="--i:15px" aria-hidden="true"></span> WITA</span>
                <details class="profile-menu">
                    <summary class="profile" aria-label="Profil {{ $u->name }}">
                        <span class="avatar" aria-hidden="true">{{ $initials($u->name) }}</span>
                        <span><strong>{{ $u->name }}</strong><small>{{ $role }}</small></span>
                        <span class="ico glyph-chevron-down" style="--i:13px" aria-hidden="true"></span>
                    </summary>
                    <form method="post" action="{{ filament()->getLogoutUrl() }}">
                        @csrf
                        <button class="btn secondary" type="submit"><x-filament::icon icon="heroicon-o-arrow-right-start-on-rectangle" class="bpr-icon" /> Keluar akun</button>
                    </form>
                </details>
            </div>
        </header>
        <div @class(['content','desk'=>$tab!=='atk'||!$admin]) id="bpr-content" >
            @if($tab==='atk'&&$admin)
                @include('panel.atk.admin')
            @else
            <header class="page-title">
                <div><h1>{{ $heading }}</h1><p>{{ $intro }}</p></div>
            </header>
            <div @class(['section-stack','atk-grid'=>$tab==='atk'&&!$admin])>
            @if(session('notice'))<p role="status" class="box">{{ session('notice') }}</p>@endif
            @if($errors->any())<div class="box text-red-800" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            @if($tab === 'kpi' || $tab === 'pengaturan-kpi')
                @include('panel.kpi.selector')
                @if($team)
                    @include($tab === 'kpi' ? 'panel.kpi.scoreboard' : 'panel.kpi.settings')
                @endif
            @elseif($administration)
                @if(isset($configPages[$tab]))
                    <nav aria-label="Pengaturan Kegiatan" class="bpr-admin-tabs">
                        @foreach($configPages as $key=>$label)
                            <a href="{{ $workspaceUrl.'?'.http_build_query(array_filter(['tab'=>$key,'team_id'=>$f['team_id']])) }}"
                               @if($tab===$key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>
                @endif
                @include('panel.admin.'.$tab)
            @elseif($tab==='atk')
                @include('panel.atk.workspace')
            @else
                @include('panel.dashboard-filters')
                @if($tab === 'ringkasan')
                    @include('panel.overview')
                @endif
                @if(isset($reports))
                    @include('panel.activity-review')
                @endif
@if($tab==='istirahat')
@include('panel.attendance-matrix')
<section class="box"><h2>Koreksi istirahat</h2>@forelse($corrections as $c)<article class="border-b py-3"><h3>{{ $staff->firstWhere('id',$c->user_id)?->name }} · {{ $c->work_date }}</h3>
<p>{{ $c->action==='break_start'?'Mulai istirahat':'Selesai istirahat' }} · {{ $c->previous_at?\Carbon\Carbon::parse($c->previous_at,'UTC')->tz('Asia/Makassar')->format('H:i'):'Tambahan' }} → {{ \Carbon\Carbon::parse($c->proposed_at,'UTC')->tz('Asia/Makassar')->format('H:i') }} WITA · {{ $c->status }}</p><p>{{ $c->reason }} {{ $c->note }}</p>
@if($lead && $c->status==='Dikirim')<form method="post" class="controls" action="{{ url('operasi/koreksi/'.$c->id) }}">@csrf @include('panel.decision',['returnLabel'=>'Tolak'])</form>@endif</article>@empty<p>Belum ada permohonan.</p>@endforelse{{ $corrections->links() }}</section>
@endif
            @endif
            </div>
            @endif
        </div>
    </div>
</div>
</x-filament-panels::page>
