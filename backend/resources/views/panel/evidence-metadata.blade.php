@php
    $source = $capture['source'] ?? '';
    $sourceLabel = match($source) {'camera'=>'Kamera aplikasi','gallery'=>'Galeri','pdf'=>'Dokumen PDF',default=>'Lampiran lama'};
    $hasGps = isset($capture['lat'],$capture['lon'],$capture['accuracy']);
@endphp
<dl class="grid gap-2 rounded-lg bg-slate-50 p-3 text-sm sm:grid-cols-2">
    <div><dt class="font-semibold">Sumber bukti</dt><dd>{{ $sourceLabel }}</dd></div>
    <div><dt class="font-semibold">Diterima server</dt><dd>{{ \Carbon\CarbonImmutable::parse($submitted,'UTC')->tz('Asia/Makassar')->locale('id')->translatedFormat('l, d M Y H:i:s') }} WITA</dd></div>
    @if(isset($capture['captured_at']))
    <div><dt class="font-semibold">Jam pengambilan perangkat</dt><dd>{{ \Carbon\CarbonImmutable::parse($capture['captured_at'], 'UTC')->tz('Asia/Makassar')->locale('id')->translatedFormat('l, d M Y H:i:s') }} WITA</dd></div>
    @endif
    @if($hasGps)
    <div><dt class="font-semibold">GPS perangkat</dt><dd>{{ number_format($capture['lat'],5,'.','') }}, {{ number_format($capture['lon'],5,'.','') }} · ±{{ number_format($capture['accuracy'],0) }} m</dd></div>
    @endif
    @if($source==='camera' && (!$hasGps || $capture['accuracy']>100))
    <div><span class="tag warn">{{ $hasGps?'Akurasi rendah · perlu reviu':'GPS belum tersedia · perlu reviu' }}</span></div>
    @endif
</dl>
