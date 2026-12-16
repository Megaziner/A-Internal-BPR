<section class="box bpr-admin-box">
    <header class="bpr-admin-bar">
        <h2>Daftar jenis kegiatan</h2>
        <a class="action" href="{{ $workspaceUrl.'?'.http_build_query(array_filter(['tab'=>'jenis','baru'=>1,'team_id'=>$f['team_id']])) }}">
            <x-filament::icon icon="heroicon-o-plus" class="bpr-icon" /> Tambah jenis
        </a>
    </header>
    @include('panel.admin.team-filter',['context'=>'jenis'])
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
                        <td><a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'formulir','type'=>$type->id,'team_id'=>$type->team_id]) }}">Buka editor</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada jenis kegiatan untuk pilihan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@if(request()->boolean('baru'))
    <dialog class="bpr-admin-drawer" data-admin-drawer open aria-labelledby="bpr-kind-title">
        <header class="bpr-admin-bar"><h2 id="bpr-kind-title">Tambah jenis kegiatan</h2><a class="bpr-secondary" data-close-drawer href="{{ $workspaceUrl.'?'.http_build_query(array_filter(['tab'=>'jenis','team_id'=>$f['team_id']])) }}">Tutup</a></header>
        <p class="bpr-muted">Terbitkan formulir sebelum jenis kegiatan ini muncul untuk petugas.</p>
        @if($errors->any())<div role="alert" class="bpr-admin-warning">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form class="bpr-admin-form" method="post" action="{{ url('operasi/jenis') }}">
            @csrf
            <label>Tim<select name="team_id" required>
                @foreach($teams as $team)<option value="{{ $team->id }}" @selected(old('team_id',$f['team_id'])==$team->id)>{{ $team->name }}</option>@endforeach
            </select></label>
            <label>Nama kegiatan<input name="label" value="{{ old('label') }}" required maxlength="80" autofocus></label>
            <div class="bpr-admin-actions"><button type="submit">Simpan jenis</button></div>
        </form>
    </dialog>
@endif
