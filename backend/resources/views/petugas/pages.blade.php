@if($meta['last_page'] > 1 || $meta['page'] > 1)
    <nav class="kpi-pagination" aria-label="Navigasi halaman">
        @if($meta['page'] > 1)<a href="{{ request()->fullUrlWithQuery(['page' => $meta['page'] - 1]) }}">Sebelumnya</a>@endif
        <span>{{ $meta['page'] }} dari {{ $meta['last_page'] }}</span>
        @if($meta['page'] < $meta['last_page'])<a href="{{ request()->fullUrlWithQuery(['page' => $meta['page'] + 1]) }}">Berikutnya</a>@endif
    </nav>
@endif
