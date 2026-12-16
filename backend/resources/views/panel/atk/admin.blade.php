@php
    ['view'=>$view,'drawer'=>$drawer,'record'=>$record,'status'=>$status,'search'=>$search,'condition'=>$condition,
        'direction'=>$direction,'stats'=>$stats,'rows'=>$rows]=$atkAdmin;
    $sections=[
        'persediaan'=>['Persediaan ATK','package','Daftar persediaan','barang'],
        'pengajuan'=>['Pengajuan ATK','clipboard-list','Daftar pengajuan','pengajuan'],
        'mutasi'=>['Riwayat Mutasi','arrow-left-right','Riwayat mutasi stok','mutasi'],
    ];
    $current=['atk_view'=>$view];
    if ($view==='pengajuan') $current['atk_status']=$status;
    if ($view!=='pengajuan'&&$search!=='') $current['atk_q']=$search;
    if ($view==='persediaan'&&$condition!=='') $current['atk_stock']=$condition;
    if ($view==='mutasi'&&$direction!=='') $current['atk_move']=$direction;
    if ($rows->currentPage()>1) $current['page']=$rows->currentPage();
    $atkUrl=fn(array $params=[])=>$workspaceUrl.'?'.http_build_query(['tab'=>'atk']+$params);
    $drawerUrl=fn($type,$id=null)=>$atkUrl($current+['atk_drawer'=>$type,'atk_id'=>$id]);
    $closeUrl=$atkUrl($current);
    $num=fn($number)=>number_format($number,0,',','.');
    $wita=fn($date)=>\Carbon\CarbonImmutable::parse($date,'UTC')->tz('Asia/Makassar');
    $tone=fn($state)=>match($state){'Menunggu'=>'warm','Disetujui'=>'green',default=>''};
@endphp
<div class="page-title">
    <div><h1>Pengelolaan ATK</h1><p>Kelola persediaan, pengajuan barang, dan mutasi stok.</p></div>
    <div class="heading-actions">
        <a class="btn secondary" href="{{ $drawerUrl('export') }}">Unduh Excel</a>
        @if($view==='persediaan')
            <a class="btn" href="{{ $drawerUrl('new') }}"><span class="ico glyph-plus" aria-hidden="true"></span>Tambah barang</a>
        @endif
    </div>
</div>
@if(session('notice'))<p class="surface form-notice" role="status">{{ session('notice') }}</p>@endif
@if(!$drawer && $errors->any())
    <div class="surface form-notice form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
@endif
<section class="metrics" aria-label="Ringkasan ATK">
    <article class="surface metric"><span class="tile"><span class="ico glyph-package" aria-hidden="true"></span></span>
        <div class="metric-text"><p class="metric-label">Jenis barang</p><strong class="metric-num">{{ $num($stats['items']) }}</strong></div></article>
    <article class="surface metric"><span class="tile warm"><span class="ico glyph-package-open" aria-hidden="true"></span></span>
        <div class="metric-text"><p class="metric-label">Stok habis</p><strong class="metric-num">{{ $num($stats['empty']) }}</strong></div></article>
    <a class="surface metric metric-action" href="{{ $atkUrl(['atk_view'=>'pengajuan','atk_status'=>'Menunggu']) }}">
        <span class="tile green"><span class="ico glyph-clipboard-list" aria-hidden="true"></span></span>
        <div class="metric-text"><p class="metric-label">Pengajuan menunggu</p><strong class="metric-num">{{ $num($stats['waiting']) }}</strong></div>
    </a>
</section>
<section class="surface" aria-label="Pengelolaan ATK">
    <nav class="tabs" aria-label="Bagian ATK">
        @foreach($sections as $key=>[$label,$icon])
            <a class="tab" href="{{ $atkUrl(['atk_view'=>$key]) }}" @if($view===$key) aria-current="page" @endif><span class="ico glyph-{{ $icon }}" aria-hidden="true"></span>{{ $label }}</a>
        @endforeach
    </nav>
    <header class="section-head">
        <div><h2>{{ $sections[$view][2] }}</h2>
            @if($view==='pengajuan')<p class="caption">Pengajuan disetujui tercatat sebagai stok keluar.</p>@endif
        </div>
        <form class="controls" method="get" action="{{ $workspaceUrl }}">
            <input type="hidden" name="tab" value="atk">
            <input type="hidden" name="atk_view" value="{{ $view }}">
            @if($view!=='pengajuan')
                <label class="search"><span class="ico glyph-search" aria-hidden="true"></span><span class="sr-only">Cari nama atau kode</span>
                    <input name="atk_q" type="search" value="{{ $search }}" maxlength="80" placeholder="Cari nama atau kode" autocomplete="off">
                </label>
            @endif
            <label class="select">
                @if($view==='persediaan')
                    <span class="sr-only">Kondisi stok</span>
                    <select name="atk_stock" data-atk-filter>
                        @foreach([''=>'Semua stok','available'=>'Tersedia','empty'=>'Habis'] as $key=>$label)
                            <option value="{{ $key }}" @selected($condition===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                @elseif($view==='pengajuan')
                    <span class="sr-only">Status pengajuan</span>
                    <select name="atk_status" data-atk-filter>
                        @foreach(['Menunggu','Disetujui','Ditolak',''] as $key)
                            <option value="{{ $key }}" @selected($status===$key)>{{ $key ?: 'Semua status' }}</option>
                        @endforeach
                    </select>
                @else
                    <span class="sr-only">Jenis mutasi</span>
                    <select name="atk_move" data-atk-filter>
                        @foreach([''=>'Semua mutasi','in'=>'Stok masuk','out'=>'Stok keluar'] as $key=>$label)
                            <option value="{{ $key }}" @selected($direction===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
                <span class="ico glyph-chevron-down" aria-hidden="true"></span>
            </label>
            <button type="submit" class="btn secondary small atk-filter-button">Terapkan</button>
        </form>
    </header>
    @if($rows->isNotEmpty())
        <div class="table-box" role="region" aria-label="{{ $sections[$view][2] }}" tabindex="0">
            @if($view==='persediaan')
                <table>
                    <thead><tr><th scope="col">Barang</th><th scope="col">Kode</th><th scope="col" class="right">Stok tersedia</th><th scope="col" class="right">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($rows as $item)
                            <tr>
                                <th scope="row" class="item-name">{{ $item->name }}@if($item->category)<div class="caption">{{ $item->category }}</div>@endif</th>
                                <td class="item-code">{{ $item->code }}</td>
                                <td class="right qty">@if((int)$item->stock===0)<span class="pill warm">Habis</span> @endif<strong>{{ $num($item->stock) }}</strong><span class="unit">{{ $item->unit }}</span></td>
                                <td class="right"><a class="btn text small" href="{{ $drawerUrl('item',$item->id) }}" aria-label="Atur {{ $item->name }}">Atur</a>
                                    <a class="btn secondary small" href="{{ $drawerUrl('restock',$item->id) }}" aria-label="Tambah stok {{ $item->name }}"><span class="ico glyph-plus" aria-hidden="true"></span>Tambah stok</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($view==='pengajuan')
                <table>
                    <thead><tr><th scope="col">Pengajuan</th><th scope="col">Petugas</th><th scope="col">Barang</th><th scope="col" class="right">Jumlah</th><th scope="col">Status</th><th scope="col" class="right">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach($rows as $entry)
                            <tr>
                                <th scope="row"><span title="{{ $entry['id'] }}">#{{ substr($entry['id'],-8) }}</span><div class="caption">{{ $wita($entry['created_at'])->format('d/m/Y') }}</div></th>
                                <td>{{ $entry['requester'] }}@if($entry['unit_name'])<div class="caption">{{ $entry['unit_name'] }}</div>@endif</td>
                                <td>{{ $entry['items'][0]->name ?? '—' }}@if(count($entry['items'])>1)<div class="caption">+{{ count($entry['items'])-1 }} barang lain</div>@endif</td>
                                <td class="right qty">@if(count($entry['items'])===1)<strong>{{ $num($entry['items'][0]->quantity) }}</strong><span class="unit">{{ $entry['items'][0]->unit }}</span>@else{{ count($entry['items']) }} jenis @endif</td>
                                <td><span class="pill {{ $tone($entry['status']) }}">{{ $entry['status'] }}</span></td>
                                <td class="right"><a class="btn secondary small" href="{{ $drawerUrl('request',$entry['id']) }}">Lihat rincian</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <table class="history-table">
                    <thead><tr><th scope="col">Waktu (WITA)</th><th scope="col">Barang</th><th scope="col" class="right">Perubahan</th><th scope="col" class="right">Sisa stok</th><th scope="col">Pelaksana</th><th scope="col">Keterangan</th></tr></thead>
                    <tbody>
                        @foreach($rows as $entry)
                            <tr>
                                <td class="qty">{{ $wita($entry->created_at)->format('d/m/Y') }}<div class="caption">{{ $wita($entry->created_at)->format('H:i') }}</div></td>
                                <th scope="row">{{ $entry->name }}</th>
                                <td class="right"><span class="pill {{ $entry->delta>0?'green':'warm' }}">{{ $entry->delta>0?'+':'−' }}{{ $num(abs($entry->delta)) }} {{ $entry->unit }}</span></td>
                                <td class="right qty"><strong>{{ $num($entry->balance) }}</strong><span class="unit">{{ $entry->unit }}</span></td>
                                <td>{{ $entry->actor }}</td><td>{{ $entry->note ?? ($entry->request_id?'Pengajuan disetujui':'Stok masuk') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        <div class="table-foot"><span class="caption">{{ $num($rows->count()) }} {{ $sections[$view][3] }} ditampilkan</span>{{ $rows->links() }}</div>
    @else
        <div class="empty">
            <span class="tile green"><span class="ico glyph-{{ $sections[$view][1] }}" aria-hidden="true"></span></span>
            <h3>{{ match($view){'persediaan'=>'Barang tidak ditemukan','pengajuan'=>$status==='Menunggu'?'Belum ada pengajuan menunggu':'Belum ada pengajuan','mutasi'=>'Belum ada mutasi untuk filter ini'} }}</h3>
            @if($view==='pengajuan'&&$status!=='')
                <a class="btn secondary small" href="{{ $atkUrl(['atk_view'=>$view,'atk_status'=>'']) }}">Lihat semua pengajuan</a>
            @elseif($search!==''||$condition!==''||$direction!=='')
                <a class="btn secondary small" href="{{ $atkUrl(['atk_view'=>$view]) }}">Hapus filter</a>
            @endif
        </div>
    @endif
</section>
@if($drawer)
    @include('panel.atk.admin-drawer')
@endif
