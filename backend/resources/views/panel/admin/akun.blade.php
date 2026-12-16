<section class="box bpr-admin-box">
    <header class="bpr-admin-bar">
        <div class="bpr-admin-inline">
            <h2>Daftar akun</h2>
            <span class="bpr-pill">{{ $accounts->total() }} akun</span>
        </div>
        <a class="action" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'akun','drawer'=>'add']+$accountFilters) }}">
            <x-filament::icon icon="heroicon-o-plus" class="bpr-icon" /> Tambah akun
        </a>
    </header>
    <form class="bpr-admin-filter" action="{{ $workspaceUrl }}" method="get">
        <input type="hidden" name="tab" value="akun">
        <label>Cari akun<input name="q" type="search" value="{{ $search }}" placeholder="Nama, username, atau email" maxlength="100"></label>
        <label>Peran<select name="role">
            <option value="">Semua peran</option>
            @foreach($roles as $key=>$label)<option value="{{ $key }}" @selected($accountRole===$key)>{{ $label }}</option>@endforeach
        </select></label>
        <label>Tim<select name="team_id">
            <option value="">Semua tim</option>
            @foreach($teams as $team)<option value="{{ $team->id }}" @selected($f['team_id']==$team->id)>{{ $team->name }}</option>@endforeach
        </select></label>
        <label>Status<select name="status">
            <option value="">Semua status</option>
            <option value="active" @selected($accountStatus==='active')>Aktif</option>
            <option value="inactive" @selected($accountStatus==='inactive')>Nonaktif</option>
        </select></label>
        <button type="submit"><x-filament::icon icon="heroicon-o-funnel" class="bpr-icon" /> Filter</button>
    </form>
    <div class="table-wrap" tabindex="0" aria-label="Daftar akun dan tindakan">
        <table class="bpr-admin-table">
            <thead><tr><th scope="col">Akun</th><th scope="col">Peran</th><th scope="col">Tim</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
                @forelse($accounts as $listed)
                    <tr>
                        <td><div class="bpr-person">
                            <span class="bpr-avatar" aria-hidden="true">{{ $initials($listed->name) }}</span>
                            <div><strong>{{ $listed->name }}</strong><small>{{ $listed->username }} · {{ $listed->email }}</small></div>
                        </div></td>
                        <td><span class="bpr-pill">{{ $listed->getRoleNames()->map(fn($name)=>$roles[$name]??$name)->implode(', ') }}</span></td>
                        <td>{{ $teams->whereIn('id',$assignedByUser->get($listed->id,collect())->pluck('team_id'))->pluck('name')->implode(', ') ?: ($listed->hasAnyRole(['admin','manajemen'])?'Lintas tim':'—') }}</td>
                        <td><span @class(['bpr-pill','good'=>$listed->active])>{{ $listed->active?'Aktif':'Nonaktif' }}</span></td>
                        <td><div class="bpr-admin-actions">
                            <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'akun','drawer'=>'edit','account'=>$listed->id]+$accountFilters) }}">Ubah akses</a>
                            <a class="bpr-secondary" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'akun','drawer'=>'reset','account'=>$listed->id]+$accountFilters) }}">Reset password</a>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Akun tidak ditemukan. Ubah kata kunci atau filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <footer class="bpr-admin-table-foot">
        {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} dari {{ $accounts->total() }} akun
        @if($accountFilters)<a class="bpr-secondary" href="{{ $workspaceUrl.'?tab=akun' }}">Hapus filter</a>@endif
    </footer>
    {{ $accounts->links() }}
</section>
@if($drawer!=='')
    <dialog class="bpr-admin-drawer" data-admin-drawer open aria-labelledby="bpr-account-title">
        <header class="bpr-admin-bar">
            <h2 id="bpr-account-title">{{ $passwordResetEnabled?'Reset password':($drawer==='add'?'Tambah akun':'Ubah akses') }}</h2>
            <a class="bpr-secondary" data-close-drawer href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'akun']+$accountFilters) }}" autofocus>Tutup</a>
        </header>
        @if($errors->any())
            <div class="bpr-admin-warning" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        @if($account)
            <div class="bpr-admin-identity bpr-person">
                <span class="bpr-avatar" aria-hidden="true">{{ $initials($account->name) }}</span>
                <div><strong>{{ $account->name }}</strong><small>{{ $account->username }} · {{ $account->email }}</small></div>
            </div>
        @endif
        @if($passwordResetEnabled)
            <form class="bpr-admin-form" action="{{ url('operasi/akun/'.$account->id.'/password') }}" method="post">
                @csrf
                @include('panel.admin.password-fields')
                <p class="bpr-admin-warning">Gunakan password baru saat masuk kembali. Token perangkat yang telah diterbitkan untuk akun ini akan dicabut.</p>
                <div class="bpr-admin-actions"><button type="submit">Reset password</button></div>
            </form>
        @else
            <form class="bpr-admin-form" action="{{ url('operasi/akun') }}" method="post" data-account-form
                data-original-role="{{ $account?->getRoleNames()->first() ?? '' }}"
                data-original-teams="{{ $account ? implode(',', \App\Domain\Access::teams($account)) : '' }}"
                data-original-active="{{ $account?->active?'1':'0' }}">
                @csrf
                <input type="hidden" name="from_account_workspace" value="1">
                @if($account)<input type="hidden" name="id" value="{{ $account->id }}">@endif
                <div class="bpr-admin-fieldset">
                    <label class="bpr-span">Nama lengkap<input name="name" value="{{ old('name',$account?->name) }}" required maxlength="100"></label>
                    <label>Nama pengguna Android<input name="username" value="{{ old('username',$account?->username) }}" required maxlength="80"></label>
                    <label>Email panel<input name="email" type="email" value="{{ old('email',$account?->email) }}" required maxlength="120"></label>
                    <label class="bpr-span">Peran<select name="role" data-role @disabled($ownAccount) required>
                        @foreach($roles as $key=>$label)<option value="{{ $key }}" @selected($accountRoleValue===$key)>{{ $label }}</option>@endforeach
                    </select></label>
                </div>
                @if($ownAccount)
                    <input type="hidden" name="role" value="admin"><input type="hidden" name="active" value="1">
                @endif
                <p class="bpr-admin-info" data-role-help></p>
                <fieldset class="bpr-admin-teams" data-assignment>
                    <legend>Penugasan tim</legend>
                    @foreach($teams as $team)
                        <label><input type="checkbox" name="teams[]" value="{{ $team->id }}" @checked(in_array($team->id,(array)$accountTeams))> {{ $team->name }}</label>
                    @endforeach
                    <small data-team-help>Pilih tepat satu tim untuk Petugas atau satu atau lebih tim untuk Kepala Tim.</small>
                </fieldset>
                @if($ownAccount)
                    <p class="bpr-muted">Peran dan status akun Admin yang sedang digunakan dikunci.</p>
                @else
                    <input type="hidden" name="active" value="0">
                    <label class="bpr-checkline"><input type="checkbox" name="active" value="1" @checked(old('active',$account?->active??true))> Akun aktif</label>
                @endif
                @unless($account)
                    <input type="hidden" name="confirm_new_password" value="1">
                    @include('panel.admin.password-fields')
                @endunless
                <div class="bpr-admin-actions"><button type="submit">{{ $account?'Simpan perubahan':'Buat akun' }}</button></div>
            </form>
            @if($account)
                <div class="bpr-admin-extra">
                    <details><summary>Keamanan perangkat</summary>
                        <form method="post" action="{{ url('operasi/token/'.$account->id) }}" data-confirm="Cabut semua token perangkat untuk akun ini?">
                            @csrf<button type="submit">Cabut token perangkat</button>
                        </form>
                    </details>
                    @include('panel.face-profile')
                </div>
            @endif
        @endif
    </dialog>
@endif
