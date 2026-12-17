@php
    $series = $scoreboard['monthly'][$chart['id']] ?? [];
    $total = $scoreboard['totals'][$chart['id']];
    $through = $scoreboard['through'][$chart['id']] ?? null;
    $yearToDate = $scoreboard['ytd'][$chart['id']];
    $min = min([0, ...array_map(fn ($v) => $v['actual'] ?? 0, array_values($series))]);
    $max = max([1, ...array_map(fn ($v) => max($v['actual'] ?? 0, $v['target'] ?? 0), array_values($series))]);
    $span = $max-$min;
    $baseline = -100*$min/$span;
    $months = array_map(fn ($i) => sprintf('%04d-%02d', $year, $i), range(1,12));
@endphp
<section class="box kpi-box" id="rekap-kpi">
    <div class="kpi-heading">
        <div><h2>{{ $chart['label'] }} · {{ $chart['method'] === 'balance' ? 'Posisi bulanan' : 'Rekap Januari–Desember' }}</h2>
            <p>{{ $chart['unit'] }} · {{ $year }} · WITA</p></div>
        <div class="kpi-year-totals">
            <span>Capaian tahunan <strong>{{ $percent($total['percent']) }}</strong></span>
            @if($chart['method'] !== 'balance' && $through && $yearToDate['percent'] !== null)
                <span>Capaian s.d. {{ $monthLabel($through) }} <strong>{{ $percent($yearToDate['percent']) }}</strong></span>
            @endif
        </div>
    </div>
    <div class="kpi-board-legend"><span>Target bulanan</span><span>{{ $chart['method'] === 'balance' ? 'Posisi' : 'Realisasi' }}</span></div>
    <div class="kpi-year-scroll">
        <div class="kpi-year-bars">
            @foreach($months as $month)
                @php($value = $series[$month] ?? [])
                <div class="kpi-year-group">
                    <div class="kpi-year-track" aria-hidden="true" style="--kpi-zero:{{ $baseline }}%">
                    @foreach(['target'=>'kpi-target-bar', 'actual'=>'kpi-actual-bar'] as $kind=>$css)
                        <div>
                            @if(isset($value[$kind]))
                                <i class="{{ $css }}" style="bottom:{{ $baseline+100*min(0,$value[$kind])/$span }}%;height:{{ 100*abs($value[$kind])/$span }}%"
                                    title="{{ $number($value[$kind], $chart['unit']) }}"></i>
                            @endif
                        </div>
                    @endforeach
                    </div>
                    <small>{{ \Carbon\CarbonImmutable::parse($month.'-01')->locale('id')->translatedFormat('M') }}</small>
                </div>
            @endforeach
        </div>
    </div>
    <div class="kpi-table-scroll" tabindex="0" aria-label="Rekap indikator per bulan">
        <table class="kpi-table kpi-numbers">
            <thead><tr><th scope="col">Bulan</th><th scope="col">Target</th><th scope="col">Realisasi</th><th scope="col">Capaian</th></tr></thead>
            <tbody>
                @foreach($months as $month)
                    @php($value = $series[$month] ?? [])
                    <tr>
                        <th scope="row">{{ $monthLabel($month) }}</th>
                        <td>{{ $number($value['target'] ?? null, $chart['unit']) }}</td>
                        <td>@if(isset($value['metric'], $value['actual']))<a href="{{ $monthSource($month,$value['metric']) }}">{{ $number($value['actual'], $chart['unit']) }}</a>@else — @endif</td>
                        <td>{{ $percent($value['percent'] ?? null) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
