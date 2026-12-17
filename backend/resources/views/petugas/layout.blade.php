<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#112e50">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Petugas BPR">
    <link rel="manifest" href="{{ route('petugas.manifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/petugas-app-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/bpr-petugas.css') }}?v=0.14.0">
    <script src="{{ asset('js/bpr-petugas.js') }}?v=0.14.0" defer></script>
    <title>@yield('title', 'Hari Ini') | Petugas BPR</title>
</head>
<body>
    @php($inside = !request()->routeIs('petugas.login') && request()->user()?->hasRole('petugas'))
    <header class="portal-top">
        <div class="portal-container portal-top-inner">
            <a class="portal-brand" href="{{ $inside ? route('petugas.home') : route('petugas.login') }}">
                <img src="{{ asset('images/bpr-dashboard-brand.webp') }}" alt="" width="38" height="38">
                <span><strong>Petugas BPR</strong><small>Bank Kotabaru</small></span>
            </a>
            @if($inside)
                <form method="post" action="{{ route('petugas.logout') }}">@csrf
                    <button class="portal-signout" type="submit">Keluar</button>
                </form>
            @endif
        </div>
    </header>
    <main class="portal-container portal-main{{ $inside ? '' : ' portal-auth' }}">
        <div class="portal-notice" data-portal-toast role="status" hidden></div>
        @yield('content')
    </main>
    @if($inside)
        <nav class="portal-nav" aria-label="Navigasi petugas">
            <div class="portal-container">
                @foreach([
                    ['petugas.home', ['petugas.home', 'petugas.kpi.*'], 'Hari Ini'],
                    ['petugas.activities', ['petugas.activit*'], 'Kegiatan'],
                    ['petugas.history', ['petugas.history', 'petugas.report', 'petugas.correction', 'petugas.revision'], 'Riwayat'],
                    ['petugas.atk', ['petugas.atk'], 'ATK'],
                ] as [$route, $patterns, $label])
                    <a href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </nav>
    @endif
</body>
</html>
