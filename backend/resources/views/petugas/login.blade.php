@extends('petugas.layout')
@section('title', 'Masuk')
@section('content')
<section class="portal-card">
    <h1>Masuk sebagai petugas</h1>
    <p class="portal-muted">Gunakan akun petugas yang terdaftar di Monitoring Petugas BPR.</p>
    @if($errors->any())
        <div class="portal-notice is-error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form class="portal-form" method="post" action="{{ route('petugas.login.submit') }}">
        @csrf
        <label>Nama pengguna<input name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="120" required></label>
        <label>Sandi<input name="password" type="password" autocomplete="current-password" maxlength="200" required></label>
        <button class="portal-button" type="submit">Masuk</button>
    </form>
</section>
<p class="portal-muted">Di iPhone, buka lewat Safari lalu pilih <strong>Bagikan → Tambah ke Layar Utama</strong>.</p>
@endsection
