@extends('petugas.layout')
@section('title', 'Sumber realisasi')
@section('content')
@php($number = static fn ($value, $unit) => ($unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.'))
<section class="portal-card" id="sumber-realisasi">
    <a class="portal-link" href="{{ route('petugas.home') }}">Kembali ke Hari Ini</a>
    <h1>{{ $source['metric']->label }}</h1>
    <p class="portal-muted">Sumber realisasi periode {{ $month }} WITA</p>
    @include('kpi.source-rows', ['reportLink' => fn ($id) => route('petugas.report', $id)])
</section>
@endsection
