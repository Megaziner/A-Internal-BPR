<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="@yield('theme', '#f2f5f8')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Monitoring Petugas">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ route('petugas.manifest', absolute: false) }}?v=2">
    <link rel="apple-touch-icon" href="{{ request()->getBasePath() }}/images/petugas-app-192.png">
    <link rel="stylesheet" href="{{ asset('css/bpr-petugas-app.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/bpr-petugas-browser.css') }}?v=1">
    @yield('scripts')
    <title>Monitoring Petugas · Bank Kotabaru</title>
</head>
<body>
    @yield('body')
</body>
</html>
