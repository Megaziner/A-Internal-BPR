@extends('petugas.layout')
@section('title', 'Hari Ini')
@section('content')
@php
    $date = \Carbon\CarbonImmutable::parse($attendance['work_date'], 'Asia/Makassar')->locale('id')->translatedFormat('l, d F Y');
    $action = $attendance['available'][0] ?? null;
    $number = static fn ($value, $unit) => $value === null ? '—'
        : ($unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
@endphp
<section class="portal-hero">
    <p>{{ $date }} WITA</p>
    <h1>{{ $user['name'] }}</h1>
    <p>Tim {{ $user['team'] }}</p>
</section>
<section class="portal-card" @if($action)
    data-attendance data-action="{{ $action }}" data-date="{{ $attendance['work_date'] }}" data-version="{{ $attendance['version'] }}"
    data-key="{{ \Illuminate\Support\Str::uuid() }}" data-attendance-url="{{ route('petugas.attendance.submit') }}"
    data-face-url="{{ route('petugas.attendance.face') }}" data-face="{{ $attendance['face_required'] ? '1' : '0' }}"
@endif>
    <div class="portal-row"><h2>Istirahat</h2><span class="portal-chip">{{ $attendance['status'] }}</span></div>
    <dl class="portal-metrics">
        <div><dt>Sesi hari ini</dt><dd>{{ $attendance['break_count'] }}</dd></div>
        <div><dt>Durasi selesai</dt><dd>{{ intdiv($attendance['break_seconds'], 60) }} menit</dd></div>
    </dl>
    @if($action)
        <button class="portal-button portal-full" type="button" data-camera-open>{{ $action === 'break_start' ? 'Mulai istirahat' : 'Selesai istirahat' }}</button>
        <div class="portal-capture" data-camera-panel hidden>
            <video data-camera-video autoplay playsinline muted hidden aria-label="Pratinjau kamera"></video>
            <img data-camera-photo alt="Foto bukti istirahat" hidden>
            <div class="portal-actions">
                <button class="portal-button" type="button" data-camera-take hidden>Ambil foto dan lokasi</button>
                <button class="portal-button" type="button" data-camera-send hidden>Kirim foto</button>
                <button class="portal-button portal-secondary" type="button" data-camera-close>Batal</button>
            </div>
        </div>
        <p class="portal-notice" data-camera-message role="status" hidden></p>
    @endif
    <a class="portal-link" href="{{ route('petugas.history', ['mode' => 'istirahat']) }}">Riwayat istirahat</a>
</section>
<section class="portal-card">
    <div class="portal-row"><h2>KPI Saya</h2>@if($kpi)<span class="portal-muted">{{ $kpi['month'] }}</span>@endif</div>
    @if($kpi)
        <div class="portal-kpi-grid">
            @foreach($kpi['metrics'] as $metric)
                <article class="portal-kpi">
                    <h3>{{ $metric['label'] }}</h3>
                    <strong>{{ $number($metric['actual'], $metric['unit']) }} @if($metric['unit'] !== 'Rp')<small>{{ $metric['unit'] }}</small>@endif</strong>
                    <div class="portal-row"><span>Target {{ $number($metric['target'], $metric['unit']) }}</span><span>{{ $metric['percent'] === null ? '—' : number_format($metric['percent'], 2, ',', '.').'%' }}</span></div>
                    <a class="portal-link" href="{{ route('petugas.kpi.source', ['metric' => $metric['id'], 'month' => $kpi['month']]) }}">Lihat sumber realisasi</a>
                </article>
            @endforeach
        </div>
    @else
        <p class="portal-muted">KPI belum aktif untuk bulan ini.</p>
    @endif
</section>
@endsection
