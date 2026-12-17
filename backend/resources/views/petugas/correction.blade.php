@extends('petugas.layout')
@section('title', 'Koreksi istirahat')
@section('content')
<section class="portal-card">
    <a class="portal-link" href="{{ route('petugas.history', ['mode' => 'istirahat']) }}">Kembali</a>
    <h1>Koreksi istirahat</h1>
    <form class="portal-form" data-send method="post" action="{{ route('petugas.correction.submit') }}"
        data-key="{{ \Illuminate\Support\Str::uuid() }}" data-success="Koreksi dikirim ke Kepala Tim."
        data-done="{{ route('petugas.history', ['mode' => 'koreksi']) }}">
        @csrf
        @isset($fields['event_id'])
            <input type="hidden" name="event_id" value="{{ $fields['event_id'] }}">
        @endisset
        <label>Tanggal (WITA)<input type="date" name="work_date" value="{{ $fields['work_date'] ?? \App\Domain\Access::today() }}"
            max="{{ \App\Domain\Access::today() }}" required @isset($fields['event_id']) readonly @endisset></label>
        @if(isset($fields['event_id'], $fields['action']))
            <input type="hidden" name="action" value="{{ $fields['action'] }}">
            <p>{{ $fields['action'] === 'break_start' ? 'Mulai istirahat' : 'Selesai istirahat' }}</p>
        @else
            <label>Tindakan<select name="action" required>
                <option value="break_start">Mulai istirahat</option><option value="break_end">Selesai istirahat</option>
            </select></label>
        @endif
        <label>Jam usulan (WITA)<input type="time" name="time" required></label>
        <label>Alasan<textarea name="reason" minlength="3" maxlength="1000" required rows="3"></textarea></label>
        <p class="portal-notice" data-form-message role="status" hidden></p>
        <button class="portal-button" type="submit">Kirim koreksi</button>
    </form>
</section>
@endsection
