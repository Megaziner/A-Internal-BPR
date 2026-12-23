@extends('petugas.document')

@section('scripts')
    <script src="{{ asset('js/bpr-petugas-camera.js') }}?v=4" defer></script>
    <script src="{{ asset('js/bpr-petugas-browser.js') }}?v=3" defer></script>
    <script src="{{ asset('js/bpr-petugas-app.js') }}?v=6" defer></script>
@endsection

@section('body')
    <main class="phone" id="phone"
        data-officer="{{ request()->user()->id }}"
        data-base="{{ route('petugas.home', absolute: false) }}"
        data-login="{{ route('petugas.login', absolute: false) }}"
        @if(filled(config('petugas_watermark.geoapify_key')) || config('petugas_watermark.reverse_url'))
            data-camera-address="{{ route('petugas.camera.address', absolute: false) }}"
        @endif
        data-screen="{{ $screen ?? 'today' }}"
        data-selected="{{ $selected ?? '' }}">
        <div id="app" class="app"></div>
        <div id="overlays"></div>
        <div class="toast" id="toast" role="status" aria-live="polite"></div>
        <noscript>Aktifkan JavaScript untuk menggunakan Monitoring Petugas.</noscript>
    </main>
@endsection
