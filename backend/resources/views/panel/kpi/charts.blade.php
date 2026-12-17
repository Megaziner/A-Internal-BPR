@php
    $selected = $chart['id'];
    $rows = collect($scoreboard['rows'])->sortByDesc(fn ($row) => $row['values'][$selected]['actual']);
    $scale = max(1, (float) $rows->max(fn ($row) => max(
        $row['values'][$selected]['actual'] ?? 0, $row['values'][$selected]['target'] ?? 0
    )));
    $type = $chart['method'] === 'balance' ? 'Posisi per tanggal' : 'Realisasi kumulatif';
    $funding = collect($scoreboard['metrics'])->where('method', 'funding')->unique('product');
    $fundingScale = max(1, (float) $funding->max(fn ($item) => max(
        $scoreboard['totals'][$item['id']]['target'] ?? 0, $scoreboard['totals'][$item['id']]['actual'] ?? 0
    )));
@endphp
<div class="kpi-chart-grid">
    <article class="kpi-chart-card">
        <h3>Target dan realisasi per petugas</h3>
        <div class="kpi-legend" aria-hidden="true"><span>Target</span><span>Realisasi</span></div>
        <div class="kpi-bar-chart">
            @forelse($rows as $row)
                @php($score = $row['values'][$selected])
                <div class="kpi-chart-row">
                    <a href="{{ $sourceUrl($selected, $row['id']) }}">{{ $row['name'] }}</a>
                    <div class="kpi-bars" aria-hidden="true">
                        <span><i style="width:{{ 100 * ($score['target'] ?? 0) / $scale }}%"></i></span>
                        <span><i style="width:{{ 100 * max(0, $score['actual'] ?? 0) / $scale }}%"></i></span>
                    </div>
                    <small>Target {{ $number($score['target'], $chart['unit']) }} · Realisasi {{ $number($score['actual'], $chart['unit']) }}</small>
                </div>
            @empty
                <p>Belum ada petugas untuk ditampilkan.</p>
            @endforelse
        </div>
    </article>
    <article class="kpi-chart-card">
        <h3>{{ $type }}</h3>
        @if($points)
            <p>{{ $chart['unit'] }} · Tanggal WITA</p>
            <div class="kpi-trend" data-kpi-trend data-unit="{{ $chart['unit'] }}" data-target="{{ $scoreboard['totals'][$selected]['target'] }}">
                <script type="application/json" data-kpi-points>@json($points)</script>
                <canvas role="img" aria-label="{{ $type }} untuk {{ $chart['label'] }}. Rincian angka ada di bawah grafik."></canvas>
            </div>
            @if($scoreboard['totals'][$selected]['target'] !== null)<p class="kpi-axis-legend">Garis putus-putus menunjukkan target periode.</p>@endif
            <details class="kpi-chart-data">
                <summary>Lihat angka per tanggal</summary>
                <table class="kpi-table">
                    <thead><tr><th scope="col">Tanggal WITA</th><th scope="col">{{ $type }}</th></tr></thead>
                    <tbody>
                        @foreach($points as $point)
                            <tr><td>{{ $point['date'] }}</td><td>{{ $number($point['value'], $chart['unit']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @else
            <p>Belum ada data sumber untuk grafik ini.</p>
        @endif
    </article>
</div>
@if($funding->count() > 1)
    <article class="kpi-chart-card">
        <h3>Target dan realisasi per produk DPK</h3>
        <div class="kpi-legend" aria-hidden="true"><span>Target</span><span>Realisasi</span></div>
        <div class="kpi-chart-grid">
            @foreach($funding as $item)
                @php($score = $scoreboard['totals'][$item['id']])
                <div class="kpi-chart-row">
                    <a href="{{ $sourceUrl($item['id']) }}">{{ $item['product'] }}</a>
                    <div class="kpi-bars" aria-hidden="true">
                        <span><i style="width:{{ 100 * ($score['target'] ?? 0) / $fundingScale }}%"></i></span>
                        <span><i style="width:{{ 100 * ($score['actual'] ?? 0) / $fundingScale }}%"></i></span>
                    </div>
                    <small>Target {{ $number($score['target'], 'Rp') }} · Realisasi {{ $number($score['actual'], 'Rp') }}</small>
                </div>
            @endforeach
        </div>
    </article>
@endif
