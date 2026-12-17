@php($entries = $source['rows']->fragment('sumber-realisasi'))
@if($entries->count())
    <div class="kpi-table-scroll" tabindex="0" aria-label="Tabel sumber realisasi">
        <table class="kpi-table">
            <thead><tr><th scope="col">Tanggal WITA</th><th scope="col">Petugas</th><th scope="col">Referensi</th><th scope="col">Realisasi</th></tr></thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        <td><time datetime="{{ $entry['date'] }}">{{ $entry['date'] }}</time></td>
                        <td>{{ $entry['name'] }}</td>
                        <td>
                            @if($entry['report'])<a href="{{ $reportLink($entry['report']) }}">{{ $entry['reference'] }}</a>
                            @else{{ $entry['reference'] ?? '—' }}@endif
                        </td>
                        <td>{{ $number($entry['amount'], $source['metric']->unit) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p>Belum ada transaksi atau laporan yang berkontribusi pada halaman ini.</p>
@endif
@if($entries->hasPages())
    <nav class="kpi-pagination" aria-label="Halaman sumber realisasi">
        @if($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">Sebelumnya</a>@endif
        <span>{{ $entries->currentPage() }} dari {{ $entries->lastPage() }}</span>
        @if($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}">Berikutnya</a>@endif
    </nav>
@endif
