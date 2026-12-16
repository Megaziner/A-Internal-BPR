<section class="box bpr-admin-box">
    <header class="bpr-admin-bar">
        <div class="bpr-admin-inline"><h2>Daftar tim</h2><span class="bpr-pill">{{ $teams->count() }} tim</span></div>
        <a class="action" href="{{ $workspaceUrl.'?tab=tim&baru=1' }}"><x-filament::icon icon="heroicon-o-plus" class="bpr-icon" /> Tambah tim</a>
    </header>
    <div class="table-wrap" tabindex="0" aria-label="Daftar tim">
        <table class="bpr-admin-table">
            <thead><tr><th scope="col">Tim</th><th scope="col">Kepala tim aktif</th><th scope="col">Petugas aktif</th><th scope="col">Jenis kegiatan</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
                @forelse($teams as $team)
                    <tr>
                        <td><strong>{{ $team->name }}</strong></td>
                        <td>{{ $teamLeads->get($team->id,collect())->pluck('name')->unique()->implode(', ') ?: 'Belum ditugaskan' }}</td>
                        <td>{{ $teamStaffCounts->get($team->id,0) }}</td>
                        <td>{{ $typeCounts->get($team->id,0) }}</td>
                        <td><a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'akun','team_id'=>$team->id]) }}">Lihat akun</a> <a class="bpr-secondary" href="{{ $workspaceUrl.'?tab=pengaturan-kpi&team_id='.$team->id }}">Atur KPI</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada tim.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="bpr-muted">Pilih tim pada menu Manajemen Akun untuk menugaskan Kepala Tim atau Petugas.</p>
</section>
@if(request()->boolean('baru'))
    <dialog class="bpr-admin-drawer" data-admin-drawer open aria-labelledby="bpr-team-title">
        <header class="bpr-admin-bar"><h2 id="bpr-team-title">Tambah tim</h2><a class="bpr-secondary" data-close-drawer href="{{ $workspaceUrl.'?tab=tim' }}">Tutup</a></header>
        <p class="bpr-muted">Tim baru bisa langsung dipilih di Manajemen Akun dan Jenis Kegiatan.</p>
        @error('name')<p class="bpr-admin-warning" role="alert">{{ $message }}</p>@enderror
        <form class="bpr-admin-form" method="post" action="{{ url('operasi/tim') }}">
            @csrf
            <label>Nama tim<input name="name" value="{{ old('name') }}" maxlength="80" required autofocus></label>
            <div class="bpr-admin-actions"><button type="submit">Simpan tim</button></div>
        </form>
    </dialog>
@endif
