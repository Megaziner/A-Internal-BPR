@extends('petugas.layout')
@section('title', 'Kegiatan')
@section('content')
<section class="portal-card">
    <h1>Kegiatan</h1>
    <p class="portal-muted">Pilih formulir sesuai kegiatan Anda.</p>
    <div class="portal-list">
        @forelse($types as $type)
            <a class="portal-list-link" href="{{ route('petugas.activity', $type->id) }}">{{ $type->label }} <span aria-hidden="true">›</span></a>
        @empty
            <p class="portal-muted">Belum ada formulir yang diterbitkan untuk tim Anda.</p>
        @endforelse
    </div>
</section>
@endsection
