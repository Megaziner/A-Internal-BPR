<div class="kpi-trend" data-kpi-trend data-unit="{{ $chart['unit'] }}" data-target="{{ $scoreboard['totals'][$chart['id']]['target'] }}">
    <script type="application/json" data-kpi-points>@json($points)</script>
    <canvas role="img" aria-label="Tren harian {{ $chart['label'] }}"></canvas>
</div>
<details class="kpi-chart-data">
    <summary>Lihat angka per tanggal</summary>
    <table class="kpi-table">
        <thead><tr><th scope="col">Tanggal WITA</th><th scope="col">{{ $chart['method'] === 'balance' ? 'Posisi' : 'Realisasi kumulatif' }}</th></tr></thead>
        <tbody>@foreach($points as $point)
            <tr><td>{{ $point['date'] }}</td><td>{{ $number($point['value'], $chart['unit']) }}</td></tr>
        @endforeach</tbody>
    </table>
</details>
