@php
    $id = $indicator['id'];
    $visual = collect($ranked)->filter(fn ($row) => isset($row['values'][$id]));
    $hasMore = $visual->count() > 5 && $funding && $person === null;
    if ($hasMore) {
        $visual = $visual->take(5);
    }
    $values = $visual->flatMap(fn ($row) => [$row['values'][$id]['target'], $row['values'][$id]['actual']])->filter(fn ($value) => $value !== null);
    $scale = \App\Domain\KpiBarScale::fromValues($values->all(), $indicator['unit']);
    $ticks = $scale->ticks();
    $zero = $scale->position(0);
    $hasActual = $visual->contains(fn ($row) => $row['values'][$id]['actual'] !== null);
@endphp
<article class="kpi-chart-card kpi-grouped-chart" data-kpi-grouped-chart>
    <div class="kpi-chart-heading">
        <div>
            <h3>{{ $indicator['label'] }} · Target dan realisasi</h3>
            <p>{{ $annualView ? 'Per petugas tahun '.$year : ($hasMore ? 'Top 5 marketing' : 'Per petugas') }} · {{ $scale->unit }}</p>
        </div>
        <div class="kpi-board-legend"><span>Target</span><span>Realisasi</span></div>
    </div>
    @if($visual->isNotEmpty())
        @unless($hasActual)<p class="kpi-data-missing">Realisasi belum tersedia.</p>@endunless
        <div class="kpi-plot-scale" aria-hidden="true">
            <div class="kpi-plot-axis">
                @foreach($ticks as $tick)
                    <span @class(['axis-start'=>$loop->first,'axis-end'=>$loop->last]) style="left:{{ $tick['at'] }}%">{{ $tick['label'] }}</span>
                @endforeach
            </div>
        </div>
        <ul class="kpi-plot-list">
            @foreach($visual as $row)
                @php
                    $v = $row['values'][$id];
                @endphp
                <li class="kpi-plot-row">
                    <div class="kpi-plot-person">
                        <a href="{{ $sourceUrl($id, $row['id']) }}">{{ $row['name'] }}</a>
                        @if($v['percent'] !== null)<small>{{ $percent($v['percent']) }}</small>@endif
                    </div>
                    <div class="kpi-plot-series">
                        @foreach(['target'=>'Target','actual'=>'Realisasi'] as $kind=>$label)
                            @php
                                $value = $v[$kind];
                                $point = $value === null ? $zero : $scale->position($value);
                            @endphp
                            <div class="kpi-plot-line" role="img" aria-label="{{ $label }} {{ $number($value, $indicator['unit']) }}">
                                <div class="kpi-plot-track" aria-hidden="true">
                                    @foreach($ticks as $tick)<span class="kpi-plot-gridline" style="left:{{ $tick['at'] }}%"></span>@endforeach
                                    <span class="kpi-plot-zero" style="left:{{ $zero }}%"></span>
                                    @if($value !== null && $value != 0)
                                        <i @class(['kpi-target-bar'=>$kind === 'target','kpi-actual-bar'=>$kind === 'actual'])
                                            style="left:{{ min($point,$zero) }}%;width:{{ abs($point-$zero) }}%"></i>
                                    @endif
                                </div>
                                <span @class(['kpi-plot-value','is-actual'=>$kind==='actual']) title="{{ $number($value, $indicator['unit']) }}">{{ $scale->label($value) }}</span>
                            </div>
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ul>
        @if($hasMore)<a class="kpi-chart-detail" href="#rincian-kpi">Lihat seluruh petugas</a>@endif
    @else
        <p>Belum ada petugas pada periode ini.</p>
    @endif
</article>
