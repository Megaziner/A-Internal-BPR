@extends('petugas.layout')
@section('title', $form['label'])
@section('content')
<section class="portal-card">
    <a class="portal-link" href="{{ $report ? route('petugas.report', $report['id']) : route('petugas.activities') }}">Kembali</a>
    <h1>{{ $form['label'] }}</h1>
    @if($report)<p class="portal-muted">Periksa kembali isian dan lampirkan bukti yang diperlukan untuk revisi.</p>@endif
    <form class="portal-form" data-send data-conditional method="post" enctype="multipart/form-data"
        action="{{ $report ? route('petugas.revision.submit', $report['id']) : route('petugas.activity.submit') }}"
        data-key="{{ \Illuminate\Support\Str::uuid() }}" data-done="{{ route('petugas.history') }}" data-success="Laporan kegiatan tercatat.">
        @csrf
        <input type="hidden" name="client_draft_id" value="{{ $draftId }}">
        <input type="hidden" name="type_id" value="{{ $form['type_id'] }}">
        <input type="hidden" name="form_version_id" value="{{ $form['id'] }}">
        @if($report)
            <input type="hidden" name="version" value="{{ $report['version'] }}">
            <input type="hidden" name="work_date" value="{{ $report['work_date'] }}">
            <p class="portal-muted">{{ $report['work_date'] }} WITA</p>
        @else
            <label>Tanggal kegiatan (WITA)<input type="date" name="work_date" value="{{ \App\Domain\Access::today() }}" max="{{ \App\Domain\Access::today() }}" required></label>
        @endif
        @foreach($form['fields'] as $field)
            @php($key = $field['key'])
            <label data-field="{{ $key }}" data-required="{{ $field['required'] ? '1' : '0' }}"
                @if(!empty($field['when'])) data-when="{{ $field['when'] }}" data-value="{{ $field['value'] ?? '' }}" hidden @endif>
                <span>{{ $field['label'] }} @if($field['required'])<span aria-hidden="true">*</span>@endif</span>
                @switch($field['type'])
                    @case('choice')
                        <select name="payload[{{ $key }}]">
                            <option value="">Pilih</option>
                            @foreach($field['options'] as $option)
                                <option @selected(($values[$key] ?? null) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        @break
                    @case('evidence')
                        <input name="evidence" type="file" accept="image/jpeg,image/png,application/pdf">
                        <small>Maksimal 5 MB. Foto JPEG, PNG, atau PDF.</small>
                        @break
                    @case('number')
                        <input name="payload[{{ $key }}]" type="number" inputmode="decimal" step="any" value="{{ $values[$key] ?? '' }}">
                        @break
                    @case('time')
                        <input name="payload[{{ $key }}]" type="time" value="{{ $values[$key] ?? '' }}">
                        @break
                    @default
                        <textarea name="payload[{{ $key }}]" rows="2" maxlength="1500">{{ $values[$key] ?? '' }}</textarea>
                @endswitch
            </label>
        @endforeach
        <p class="portal-notice" data-form-message role="status" hidden></p>
        <button class="portal-button" type="submit">Kirim laporan</button>
    </form>
</section>
@endsection
