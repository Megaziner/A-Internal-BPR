<dialog class="break-photo-dialog" id="break-photo-dialog" aria-labelledby="break-photo-title"
    @if($breakDetail) open data-return-url="{{ $closeUrl.'#bpr-break-'.$breakDetail['date'] }}" @endif>
    <header>
        <div><h2 id="break-photo-title">{{ $breakDetail['name'] ?? 'Foto sesi istirahat' }}</h2>
            <p id="break-photo-meta">@if($breakDetail){{ $breakDetail['team'] }} · {{ $date($breakDetail['date'])->translatedFormat('j F Y') }} · Sesi {{ $breakDetail['number'] }}@endif</p>
        </div>
        <a class="button" href="{{ $closeUrl.($breakDetail ? '#bpr-break-'.$breakDetail['date'] : '') }}" data-close-photo autofocus>Tutup</a>
    </header>
    <div class="photo-grid">
        @foreach(['start' => 'Mulai istirahat', 'end' => 'Selesai istirahat'] as $key => $label)
            @php($photoUrl = !empty($breakDetail[$key.'_photo']) ? url('operasi/istirahat/foto/'.$breakDetail[$key.'_photo']) : '')
            <figure data-photo-side="{{ $key }}">
                <figcaption><strong>Bukti {{ strtolower($label) }}</strong>
                    <span data-photo-time>{{ !empty($breakDetail[$key]) ? $breakDetail[$key].' WITA' : '—' }}</span></figcaption>
                <a target="_blank" rel="noopener" @if($photoUrl) href="{{ $photoUrl }}" @else hidden @endif>
                    <img @if($photoUrl) src="{{ $photoUrl }}" @endif alt="Bukti {{ strtolower($label) }}" decoding="async">
                </a>
                <p @if($photoUrl) hidden @endif>{{ $key === 'end' && empty($breakDetail[$key]) ? 'Jam selesai belum tercatat.' : 'Foto bukti tidak tersedia.' }}</p>
                <div class="mt-2" data-photo-metadata>
                    @if(isset($breakDetail['photo_metadata'][$key]))
                        @include('panel.evidence-metadata', $breakDetail['photo_metadata'][$key])
                    @endif
                </div>
            </figure>
        @endforeach
    </div>
</dialog>
