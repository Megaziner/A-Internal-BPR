@extends('petugas.layout')
@section('title', 'Riwayat')
@section('content')
@php
    $actionLabel = ['break_start' => 'Mulai istirahat', 'break_end' => 'Selesai istirahat'];
    $time = fn ($date) => \Carbon\CarbonImmutable::parse($date, 'UTC')->tz('Asia/Makassar')->format('H:i:s');
@endphp
<section class="portal-card">
    <h1>Riwayat</h1>
    <nav class="portal-tabs" aria-label="Jenis riwayat">
        @foreach(['kegiatan' => 'Kegiatan', 'istirahat' => 'Istirahat'] as $value => $label)
            <a href="{{ route('petugas.history', ['mode' => $value]) }}" @if($mode === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form class="portal-form portal-date-form" method="get" action="{{ route('petugas.history') }}">
        <input type="hidden" name="mode" value="{{ $mode }}">
        <label>Dari<input type="date" name="from" value="{{ $from }}" required></label>
        <label>Sampai<input type="date" name="to" value="{{ $to }}" required></label>
        <button class="portal-button portal-secondary" type="submit">Tampilkan</button>
    </form>
    @if($errors->any())<p class="portal-notice is-error" role="alert">{{ $errors->first() }}</p>@endif
    <div class="portal-list">
        @forelse($results['data'] as $entry)
            @if($mode === 'kegiatan')
                <a class="portal-list-link" href="{{ route('petugas.report', $entry->id) }}">
                    <span>{{ $entry->label }}<small>{{ $entry->work_date }} WITA</small></span><span class="portal-chip">{{ $entry->status }}</span>
                </a>
            @else
                <article class="portal-list-item">
                    <div class="portal-row"><strong>{{ $entry['work_date'] }} WITA</strong><span class="portal-chip">{{ $entry['status'] }}</span></div>
                    @foreach($entry['events'] as $event)
                        <div class="portal-row">
                            <span>{{ $actionLabel[$event['action']] }} · {{ $time($event['effective_at']) }}</span>
                        </div>
                    @endforeach
                </article>
            @endif
        @empty
            <p class="portal-muted">Belum ada catatan untuk pilihan ini.</p>
        @endforelse
    </div>
    @include('petugas.pages', ['meta' => $results['meta']])
</section>
@endsection
