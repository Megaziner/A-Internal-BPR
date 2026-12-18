@php($entries = $source['rows']->fragment('sumber-realisasi'))
@php($savings = $source['savings'] ?? null)
@if($savings !== null)
    <section aria-labelledby="rincian-produk-tabungan">
        <h3 id="rincian-produk-tabungan">Kontribusi per produk</h3>
        <p>Realisasi mengikuti bulan dan petugas yang dipilih.</p>
        <div class="kpi-table-scroll" tabindex="0" aria-label="Tabel kontribusi produk tabungan">
            <table class="kpi-table">
                <thead><tr><th scope="col">Jenis Produk</th><th scope="col">Realisasi</th></tr></thead>
                <tbody>
                    @foreach($savings as $product => $amount)
                        <tr><th scope="row">{{ $product }}</th><td>{{ $number($amount, 'Rp') }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th scope="row">Total Tabungan</th><td>{{ $number(round(array_sum($savings), 2), 'Rp') }}</td></tr>
                </tfoot>
            </table>
        </div>
    </section>
@endif
@if($entries->count())
    <div class="kpi-table-scroll" tabindex="0" aria-label="Tabel sumber realisasi">
        <table class="kpi-table">
            <thead><tr><th scope="col">Tanggal WITA</th><th scope="col">Petugas</th><th scope="col">Referensi</th>@if($savings !== null)<th scope="col">Jenis Produk</th>@endif<th scope="col">Realisasi</th></tr></thead>
            <tbody>
                @foreach($entries as $entry)
                    <tr>
                        <td><time datetime="{{ $entry['date'] }}">{{ $entry['date'] }}</time></td>
                        <td>{{ $entry['name'] }}</td>
                        <td>
                            @if($entry['report'])<a href="{{ $reportLink($entry['report']) }}">{{ $entry['reference'] }}</a>
                            @else{{ $entry['reference'] ?? '—' }}@endif
                        </td>
                        @if($savings !== null)<td>{{ $entry['product'] }}</td>@endif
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
