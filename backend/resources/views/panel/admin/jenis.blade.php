@php
    $typeFilter = ['tab'=>'jenis', 'team_id'=>$f['team_id']];
    $typeListUrl = $workspaceUrl.'?'.http_build_query($typeFilter);
@endphp
<section class="box bpr-admin-box">
    <header class="bpr-admin-bar">
        <h2>{{ $archiveView ? 'Arsip jenis kegiatan' : 'Daftar jenis kegiatan' }}</h2>
        <div class="bpr-admin-actions">
            @if($archiveView)
                <a class="bpr-secondary" href="{{ $typeListUrl }}">Daftar aktif</a>
            @else
                <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query($typeFilter+['arsip'=>1]) }}">Arsip</a>
                <a class="action" href="{{ $workspaceUrl.'?'.http_build_query($typeFilter+['baru'=>1]) }}">
                    <x-filament::icon icon="heroicon-o-plus" class="bpr-icon" /> Tambah jenis
                </a>
            @endif
        </div>
    </header>
    @include('panel.admin.team-filter',['context'=>'jenis','showArchive'=>$archiveView])
    <div class="table-wrap" tabindex="0" aria-label="Daftar jenis kegiatan">
        <table class="bpr-admin-table">
            <thead><tr><th scope="col">Jenis kegiatan</th><th scope="col">Tim</th><th scope="col">Formulir</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
                @forelse($listedTypes as $type)
                    <tr>
                        <td><strong>{{ $type->label }}</strong></td>
                        <td>{{ $teams->firstWhere('id',$type->team_id)?->name }}</td>
                        <td>
                            @if($versions->get($type->id)?->firstWhere('state','published'))
                                <span class="bpr-pill good">Terbit · v{{ $versions->get($type->id)->firstWhere('state','published')->version }}</span>
                            @else
                                <span class="bpr-pill">Belum terbit</span>
                            @endif
                            @if($versions->get($type->id)?->firstWhere('state','draft'))
                                <span class="bpr-pill warn">Draf · v{{ $versions->get($type->id)->firstWhere('state','draft')->version }}</span>
                            @endif
                        </td>
                        <td>
                            @if($archiveView)
                                <form method="post" action="{{ route('catalog.types.restore', $type->id) }}">
                                    @csrf
                                    <input type="hidden" name="team_id" value="{{ $f['team_id'] }}">
                                    <button class="bpr-admin-outline" type="submit" aria-label="Pulihkan {{ $type->label }}">Pulihkan</button>
                                </form>
                            @else
                                <div class="bpr-admin-actions">
                                    <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'formulir','type'=>$type->id,'team_id'=>$type->team_id]) }}">Buka editor</a>
                                    <a class="bpr-secondary bpr-type-danger" aria-label="Hapus {{ $type->label }}"
                                        href="{{ $workspaceUrl.'?'.http_build_query($typeFilter+['hapus'=>$type->id]) }}">Hapus</a>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ $archiveView ? 'Arsip kosong untuk pilihan ini.' : 'Belum ada jenis kegiatan untuk pilihan ini.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@if($removal)
    <dialog class="bpr-admin-drawer" data-admin-drawer open aria-labelledby="bpr-type-remove-title">
        <header class="bpr-admin-bar">
            <h2 id="bpr-type-remove-title">Hapus jenis kegiatan</h2>
            <a class="bpr-secondary" data-close-drawer href="{{ $typeListUrl }}">Batal</a>
        </header>
        <p class="bpr-admin-identity"><strong>{{ $removal->label }}</strong><small>{{ $teams->firstWhere('id',$removal->team_id)?->name }}</small></p>
        <p>Jenis yang pernah terbit atau terhubung ke laporan atau KPI akan dipindahkan ke Arsip. Jenis yang belum digunakan akan dihapus permanen.</p>
        <form method="post" action="{{ route('catalog.types.destroy', $removal->id) }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="team_id" value="{{ $f['team_id'] }}">
            <button class="bpr-type-confirm" type="submit">Hapus jenis kegiatan</button>
        </form>
    </dialog>
@elseif(!$archiveView && request()->boolean('baru'))
    <dialog class="bpr-admin-drawer" data-admin-drawer open aria-labelledby="bpr-kind-title">
        <header class="bpr-admin-bar"><h2 id="bpr-kind-title">Tambah jenis kegiatan</h2><a class="bpr-secondary" data-close-drawer href="{{ $typeListUrl }}">Tutup</a></header>
        <p class="bpr-muted">Terbitkan formulir sebelum jenis kegiatan ini muncul untuk petugas.</p>
        @if($errors->any())<div role="alert" class="bpr-admin-warning">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form class="bpr-admin-form" method="post" action="{{ route('catalog.types.store') }}">
            @csrf
            <label>Tim<select name="team_id" required>
                @foreach($teams as $team)<option value="{{ $team->id }}" @selected(old('team_id',$f['team_id'])==$team->id)>{{ $team->name }}</option>@endforeach
            </select></label>
            <label>Nama kegiatan<input name="label" value="{{ old('label') }}" required maxlength="80" autofocus></label>
            <div class="bpr-admin-actions"><button type="submit">Simpan jenis</button></div>
        </form>
    </dialog>
@endif
