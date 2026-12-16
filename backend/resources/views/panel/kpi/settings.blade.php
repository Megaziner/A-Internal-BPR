@php
    $hasFunding = $metrics->contains(fn ($item) => $item->method === 'funding');
@endphp
<section class="box kpi-box">
    <div class="kpi-heading">
        <div>
            <h2>KPI {{ $team->name }}</h2>
            <p>Pengaturan berlaku pada bulan yang dipilih. Salin indikator pada awal bulan berikutnya untuk melanjutkan.</p>
        </div>
        <span class="kpi-status">{{ $period?->enabled ? 'Aktif' : 'Nonaktif' }}</span>
    </div>
    <form method="post" action="{{ url('operasi/kpi/pengaturan') }}" class="kpi-filters">
        @csrf
        <input type="hidden" name="team_id" value="{{ $team->id }}">
        <input type="hidden" name="month" value="{{ $kpiMonth }}">
        <label>Status KPI
            <select name="enabled">
                <option value="1" @selected($period?->enabled)>Aktif</option>
                <option value="0" @selected(!$period?->enabled)>Nonaktif</option>
            </select>
        </label>
        <label>Indikator
            <select name="preset">
                <option value="">Gunakan pengaturan yang ada</option>
                @unless($hasFunding)<option value="funding">Tambahkan paket Funding (DPK)</option>@endunless
                @if($metrics->isEmpty())<option value="previous">Salin indikator dari periode sebelumnya</option>@endif
            </select>
        </label>
        <button type="submit" class="btn">Simpan pengaturan</button>
    </form>
    @if($hasFunding)
        <p>Petugas memakai formulir <strong>{{ $matchingForms->get($metrics->firstWhere('method', 'funding')->activity_type_id)?->label }}</strong>.
            Untuk perpanjangan deposito, isi nominal tambahan dari luar bank.</p>
    @endif
</section>

@if($period)
    <section class="box kpi-box">
        <div class="kpi-heading"><div><h2>Indikator dan target</h2><p>Target diisi per petugas. Kolom kosong ditampilkan sebagai belum diatur.</p></div></div>
        @forelse($metrics as $metric)
            <details class="kpi-details" @if($errors->has('targets') || $errors->has('targets.*')) open @endif>
                <summary><strong>{{ $metric->label }}</strong><span>{{ $metric->unit }} · {{ $metric->enabled ? 'Aktif' : 'Nonaktif' }}</span></summary>
                <div class="kpi-detail-body">
                    <p>{{ $matchingForms->get($metric->activity_type_id)?->label ?? 'Formulir sumber' }} ·
                        {{ match($metric->method) {'funding'=>'Dana masuk dari luar bank','count'=>'Jumlah laporan',default=>'Jumlah nilai kolom angka'} }}
                        @if($metric->method !== 'funding' && $metric->choice_value) · {{ $metric->choice_value }} @endif
                    </p>
                    @if($members->isNotEmpty())
                        <form method="post" action="{{ url('operasi/kpi/indikator/'.$metric->id.'/target') }}">
                            @csrf
                            <div class="kpi-fields">
                                @foreach($members as $member)
                                    @php($amount = $targets[$metric->id][$member->id] ?? null)
                                    <label>{{ $member->name }}
                                        <input name="targets[{{ $member->id }}]" type="number" min="0" max="999999999999999"
                                            step="{{ $metric->unit === 'Rp' || $metric->method === 'count' ? '1' : '0.01' }}"
                                            value="{{ $amount === null ? '' : ($amount + 0) }}">
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="btn">Simpan target {{ $metric->label }}</button>
                        </form>
                    @else
                        <p>Belum ada petugas yang ditugaskan pada tim untuk bulan ini.</p>
                    @endif
                    <form method="post" action="{{ url('operasi/kpi/indikator/'.$metric->id.'/status') }}">
                        @csrf
                        <input type="hidden" name="enabled" value="{{ (int) !$metric->enabled }}">
                        <button type="submit" class="btn secondary">{{ $metric->enabled ? 'Nonaktifkan' : 'Aktifkan' }} indikator</button>
                    </form>
                </div>
            </details>
        @empty
            <p>Tambahkan paket Funding atau buat indikator dari formulir kegiatan.</p>
        @endforelse
    </section>

    <section class="box kpi-box">
        <div class="kpi-heading"><div><h2>Tambah indikator</h2><p>Pilih formulir yang menyediakan datanya.</p></div></div>
        @forelse($matchingForms as $form)
            <details class="kpi-details">
                <summary><strong>{{ $form->label }}</strong></summary>
                <div class="kpi-detail-body">
                    <form method="post" action="{{ url('operasi/kpi/periode/'.$period->id.'/indikator') }}">
                        @csrf
                        <input type="hidden" name="activity_type_id" value="{{ $form->id }}">
                        <div class="kpi-fields">
                            <label>Nama indikator<input name="label" maxlength="80" required></label>
                            <label>Satuan<input name="unit" placeholder="Kegiatan, nasabah, Rp" maxlength="24" required></label>
                            <label>Cara hitung
                                <select name="method" required>
                                    <option value="count">Hitung jumlah laporan</option>
                                    @if(collect($form->fields)->contains('type', 'number'))<option value="sum">Jumlahkan kolom angka</option>@endif
                                </select>
                            </label>
                            @if(collect($form->fields)->contains('type', 'number'))
                                <label>Kolom angka
                                    <select name="number_key">
                                        <option value="">Pilih jika menjumlahkan angka</option>
                                        @foreach($form->fields as $field)
                                            @if($field['type'] === 'number')<option value="{{ $field['key'] }}">{{ $field['label'] }}</option>@endif
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                            @if(collect($form->fields)->contains('type', 'choice'))
                                <label>Filter pilihan
                                    <select name="choice">
                                        <option value="">Semua laporan</option>
                                        @foreach($form->fields as $field)
                                            @if($field['type'] === 'choice')
                                                <optgroup label="{{ $field['label'] }}">
                                                    @foreach($field['options'] as $option)
                                                        <option value="{{ $field['key'].':'.$option }}">{{ $option }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                        </div>
                        <button type="submit" class="btn">Tambah indikator</button>
                    </form>
                </div>
            </details>
        @empty
            <p>Terbitkan formulir untuk tim ini melalui Editor Formulir.</p>
        @endforelse
    </section>
@endif
