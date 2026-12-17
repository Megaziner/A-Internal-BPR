@extends('petugas.layout')
@section('title', $report['label'])
@section('content')
<section class="portal-card">
    <a class="portal-link" href="{{ route('petugas.history') }}">Kembali ke riwayat</a>
    <div class="portal-row"><h1>{{ $report['label'] }}</h1><span class="portal-chip">{{ $report['status'] }}</span></div>
    <p class="portal-muted">{{ $report['work_date'] }} WITA</p>
    @foreach($report['revisions'] as $revision)
        <details class="portal-list-item" @if($loop->first) open @endif>
            <summary>Versi {{ $revision->version }}</summary>
            <dl class="portal-metrics">
                @foreach($revision->fields as $field)
                    @if(array_key_exists($field['key'], $revision->payload) && $revision->payload[$field['key']] !== null)
                        <div><dt>{{ $field['label'] }}</dt><dd>{{ $revision->payload[$field['key']] }}</dd></div>
                    @endif
                @endforeach
            </dl>
            @if($revision->note)<p>{{ $revision->note }}</p>@endif
            @if($revision->file_id)<a class="portal-link" href="{{ route('petugas.file', $revision->file_id) }}">Unduh bukti</a>@endif
        </details>
    @endforeach
    @if($report['status'] === \App\Domain\Reports::REVISION_REQUIRED)
        <a class="portal-button portal-full" href="{{ route('petugas.revision', $report['id']) }}">Perbaiki dan kirim ulang</a>
    @endif
</section>
@endsection
