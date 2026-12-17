<section class="box kpi-box" id="rincian-indikator">
    <div class="kpi-heading">
        <div><h2>{{ $chart['label'] }} · Rincian per petugas</h2><p>Pilih realisasi untuk melihat {{ $annualView ? 'rekap per bulan' : 'sumber angka' }}.</p></div>
        @if($detail)<a class="btn secondary" href="{{ $pageUrl([]) }}">Lihat papan tim</a>@endif
    </div>
    <div class="kpi-table-scroll" tabindex="0" aria-label="Rincian per petugas">
        <table class="kpi-table kpi-numbers">
            <thead><tr><th scope="col">Petugas</th><th scope="col">Target</th><th scope="col">Realisasi</th><th scope="col">Capaian</th><th scope="col">Selisih</th></tr></thead>
            <tbody>
                @forelse($ranked as $row)
                    @php($value = $row['values'][$chart['id']] ?? null)
                    <tr>
                        <th scope="row">{{ $row['name'] }}</th>
                        <td>{{ $number($value['target'] ?? null, $chart['unit']) }}</td>
                        <td>@if(isset($value['actual']))<a href="{{ $sourceUrl($chart['id'], $row['id']) }}">{{ $number($value['actual'], $chart['unit']) }}</a>@else — @endif</td>
                        <td>{{ $percent($value['percent'] ?? null) }}</td>
                        <td>{{ $number($value['gap'] ?? null, $chart['unit']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada petugas pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
