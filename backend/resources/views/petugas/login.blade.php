@extends('petugas.document')
@section('theme', '#102845')

@section('body')
<main class="login-screen">
    <div class="login-panel">
        <header class="login-brand">
            <span class="login-mark"><img src="{{ asset('images/bpr-dashboard-brand.webp') }}" alt="Logo Bank Kotabaru"></span>
            <div><strong>Monitoring Petugas</strong><span>Bank Kotabaru</span></div>
        </header>
        <section class="login-card">
            <h1>Masuk sebagai petugas</h1>
            @if($errors->any())
                <p class="form-alert" role="alert">{{ $errors->first() }}</p>
            @endif
            <form method="post" action="{{ route('petugas.login.submit') }}">
                @csrf
                <label class="login-field">
                    <input name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="120" placeholder=" " required>
                    <span>Nama pengguna</span>
                </label>
                <label class="login-field">
                    <input name="password" type="password" autocomplete="current-password" maxlength="200" placeholder=" " required>
                    <span>Sandi</span>
                </label>
                <button class="login-submit" type="submit">Masuk</button>
            </form>
        </section>
    </div>
</main>
@endsection
