@php
    $metric = $mode === 'edit' ? $focus : null;
    $initialSource = match ($metric?->method) {
        'funding' => 'funding',
        'combined' => 'combined',
        default => isset($official[$metric?->method ?? '']) ? 'official' : 'report',
    };
    $preselected = (array) old('components', $metric ? \App\Domain\KpiPlan::components($metric) : []);
    $otherRules = $metrics->whereNotNull('metric_key')->where('retired', false)
        ->whereNotIn('method', ['balance', 'combined'])->where('metric_key', '!=', $metric?->metric_key);
@endphp
<section class="box kpi-box" id="kelola-kpi">
    <div class="kpi-heading">
        <div><h2>{{ $metric ? 'Ubah indikator' : 'Tambah indikator' }} · {{ $team->name }}</h2>
            <p>Pengaturan berlaku mulai {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }}.</p>
        </div>
        <a class="btn secondary" href="{{ $settingsUrl }}">Kembali</a>
    </div>
    <form class="kpi-editor" method="post" action="{{ route('kpi.manage.save', $metric ? ['key' => $metric->metric_key] : []) }}" data-kpi-editor>
        @csrf
        <input type="hidden" name="team_id" value="{{ $team->id }}">
        <input type="hidden" name="month" value="{{ $kpiMonth }}">
        <div class="kpi-fields">
            <label>Nama indikator<input name="label" maxlength="80" value="{{ old('label', $metric?->label) }}" required></label>
            <label>Sumber realisasi
                <select name="source_type" data-kpi-source required>
                    @foreach(['report' => 'Laporan kegiatan', 'funding' => 'Laporan Dana Masuk Funding', 'official' => 'Rekap resmi (XLSX/CSV)', 'combined' => 'Gabungan indikator'] as $id => $label)
                        <option value="{{ $id }}" @selected(old('source_type', $initialSource) === $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <script type="application/json" data-kpi-forms>@json($matchingForms->values())</script>
        <div class="kpi-fields" data-source-fields="report" @if(old('source_type', $initialSource) !== 'report') hidden @endif>
            <label>Formulir terbit
                <select name="form_id" data-kpi-form>
                    <option value="">Pilih formulir</option>
                    @foreach($matchingForms as $form)
                        <option value="{{ $form->id }}" @selected(old('form_id', $metric?->activity_type_id) === $form->id)>{{ $form->label }}{{ $form->archived_at ? ' · Arsip' : '' }}</option>
                    @endforeach
                </select>
            </label>
            <label>Cara hitung
                <select name="calculation" data-kpi-calculation>
                    <option value="count" @selected(old('calculation', $metric?->method) !== 'sum')>Hitung jumlah laporan</option>
                    <option value="sum" @selected(old('calculation', $metric?->method) === 'sum')>Jumlahkan kolom angka</option>
                </select>
            </label>
            <label data-kpi-number-label>Kolom angka
                <select name="number_key" data-kpi-number data-initial="{{ old('number_key', $metric?->number_key) }}"></select>
            </label>
            <label>Syarat laporan
                <select name="filter" data-kpi-condition data-initial="{{ old('filter', $metric?->choice_key ? $metric->choice_key.':'.$metric->choice_value : '') }}"></select>
            </label>
            <label>Satuan<input name="unit" maxlength="24" placeholder="laporan, debitur, Rp" value="{{ old('unit', $metric?->unit) }}"></label>
            @if($matchingForms->isEmpty())
                <p>Terbitkan formulir tim melalui <a href="{{ $workspaceUrl.'?'.http_build_query(['tab' => 'formulir', 'team_id' => $team->id]) }}">Editor Formulir</a>.</p>
            @endif
        </div>
        <div class="kpi-fields" data-source-fields="funding" @if(old('source_type', $initialSource) !== 'funding') hidden @endif>
            <label>Produk
                <select name="product">
                    @foreach(\App\Domain\FundingKpi::PRODUCTS as $product)
                        <option @selected(old('product', $metric?->choice_value) === $product)>{{ $product }}</option>
                    @endforeach
                </select>
            </label>
            <p>Laporan Funding menghitung dana dari luar bank. Perpanjangan deposito memakai nominal tambahannya.</p>
        </div>
        <div class="kpi-fields" data-source-fields="official" @if(old('source_type', $initialSource) !== 'official') hidden @endif>
            <label>Jenis rekap
                <select name="official">
                    @foreach($official as $id => [$label, $unit])
                        <option value="{{ $id }}" @selected(old('official', $metric?->method) === $id)>{{ $label }} ({{ $unit }})</option>
                    @endforeach
                </select>
            </label>
        </div>
        <fieldset class="kpi-component-field" data-source-fields="combined" @if(old('source_type', $initialSource) !== 'combined') hidden @endif>
            <legend>Indikator sumber</legend>
            <p>Pilih setidaknya dua indikator dengan satuan yang sama.</p>
            @forelse($otherRules as $rule)
                <label class="kpi-check">
                    <input type="checkbox" name="components[]" value="{{ $rule->metric_key }}" @checked(in_array($rule->metric_key, $preselected, true))>
                    {{ $rule->label }} · {{ $rule->unit }}
                </label>
            @empty
                <p>Tambahkan indikator sumber untuk tim ini terlebih dahulu.</p>
            @endforelse
        </fieldset>
        <p class="kpi-rule-preview" data-kpi-preview aria-live="polite"></p>
        <div class="kpi-fields">
            <label>Tampilkan di ringkasan
                <select name="summary_order">
                    <option value="" @selected((string) old('summary_order', $metric?->summary_order) === '')>Otomatis sesuai papan tim</option>
                    <option value="0" @selected((string) old('summary_order', $metric?->summary_order) === '0')>Grafik dan rincian saja</option>
                    @for($i=1;$i<=4;$i++)
                        <option value="{{ $i }}" @selected((int) old('summary_order', $metric?->summary_order) === $i)>Kartu prioritas {{ $i }}</option>
                    @endfor
                </select>
                <small>Jika slot sudah dipakai, indikator sebelumnya bisa dipilih dari grafik dan rincian.</small>
            </label>
        </div>
        <label class="kpi-check">
            <input type="hidden" name="enabled" value="0">
            <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $metric ? ($metric->enabled && $period?->enabled) : true))>
            Jadikan KPI aktif untuk tim {{ $team->name }}
        </label>
        <div class="kpi-actions"><button type="submit" class="btn">Simpan indikator</button><a class="btn secondary" href="{{ $settingsUrl }}">Batal</a></div>
    </form>
</section>
