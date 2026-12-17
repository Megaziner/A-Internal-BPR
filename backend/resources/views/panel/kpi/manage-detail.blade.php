<section class="box kpi-box" id="kelola-kpi">
    <div class="kpi-heading">
        <div>
            <h2>{{ match ($mode) {'target' => 'Target', 'import' => 'Impor realisasi', default => 'Hapus indikator'} }} · {{ $focus->label }}</h2>
            <p>{{ $team->name }} · {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }} WITA</p>
        </div>
        <a class="btn secondary" href="{{ $settingsUrl }}">Kembali</a>
    </div>
    @if($mode === 'target')
        @if($focus->method === 'combined')
            <p>Target dihitung dari jumlah target indikator sumber.</p>
        @elseif($members->isEmpty())
            <p>Belum ada petugas yang ditugaskan pada tim bulan ini.</p>
        @else
            <form method="post" action="{{ route('kpi.manage.targets', $focus->metric_key) }}">
                @csrf
                <input type="hidden" name="team_id" value="{{ $team->id }}">
                <input type="hidden" name="month" value="{{ $kpiMonth }}">
                <div class="kpi-fields">
                    @foreach($members as $member)
                        @php($amount = $targets[$member->id] ?? null)
                        <label>{{ $member->name }} ({{ $focus->unit }})
                            <input type="number" name="targets[{{ $member->id }}]" min="0" max="999999999999999"
                                step="{{ \App\Domain\TeamKpi::integerTarget($focus) ? '1' : '0.01' }}"
                                value="{{ old('targets.'.$member->id, $amount) }}">
                        </label>
                    @endforeach
                </div>
                <button class="btn" type="submit">Simpan target bulanan</button>
            </form>
        @endif
    @elseif($mode === 'import')
        @php($kind = \App\Domain\KpiInputs::METHODS[$focus->method] ?? null)
        @if($kind)
            <p>Isi kolom username sesuai akun petugas pada tim ini. Gunakan tanggal di dalam bulan yang dipilih.</p>
            <form class="kpi-filters" method="post" enctype="multipart/form-data" action="{{ route('kpi.manage.import', $focus->metric_key) }}">
                @csrf
                <input type="hidden" name="team_id" value="{{ $team->id }}">
                <input type="hidden" name="month" value="{{ $kpiMonth }}">
                <label>File XLSX atau CSV UTF-8<input type="file" name="source" accept=".xlsx,.csv" required></label>
                <a class="btn secondary" href="{{ route('kpi.template', $kind) }}">Unduh format CSV</a>
                <button class="btn" type="submit">Impor realisasi</button>
            </form>
        @else
            <p>Realisasi indikator ini dihitung dari laporan atau indikator sumber.</p>
        @endif
    @else
        <p>Indikator akan keluar dari daftar KPI periode ini. Bulan berikutnya mengikuti pengaturan yang berlaku. Indikator dengan riwayat atau keterkaitan masuk ke arsip.</p>
        <form class="kpi-actions" method="post" action="{{ route('kpi.manage.state', $focus->metric_key) }}">
            @csrf
            <input type="hidden" name="team_id" value="{{ $team->id }}">
            <input type="hidden" name="month" value="{{ $kpiMonth }}">
            <input type="hidden" name="action" value="archive">
            <button type="submit" class="btn kpi-danger">Hapus indikator</button>
            <a class="btn secondary" href="{{ $settingsUrl }}">Batal</a>
        </form>
    @endif
</section>
