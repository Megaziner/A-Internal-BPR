@php
    $number = static fn ($value, $unit) => $value === null ? '—'
        : ($value < 0 ? '−' : '').($unit === 'Rp' ? 'Rp' : '').number_format(abs($value), floor($value) == $value ? 0 : 2, ',', '.');
    $compactNumber = static fn ($value, $unit) => $value === null ? '—' : match (true) {
        $unit === 'Rp' && abs($value) >= 1e9 => ($value < 0 ? '−' : '').'Rp'.number_format(abs($value)/1e9, 2, ',', '.').' miliar',
        $unit === 'Rp' && abs($value) >= 1e6 => ($value < 0 ? '−' : '').'Rp'.number_format(abs($value)/1e6, 2, ',', '.').' juta',
        default => $number($value, $unit).($unit === 'Rp' ? '' : ' '.$unit),
    };
    $percent = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.').'%';
    $monthLabel = static fn ($month) => \Carbon\CarbonImmutable::parse($month.'-01')->locale('id')->translatedFormat('F Y');
    $periodLabel = $annualView ? (string) $year : $monthLabel($kpiMonth);
    $base = ['tab'=>'kpi', 'team_id'=>$team->id, 'month'=>$kpiMonth, 'person'=>$person,
        'period_view'=>$annualView ? 'year' : null, 'year'=>$annualView ? $year : null];
    $picks = ['chart'=>$detail ? $chart['id'] ?? null : null, 'chart2'=>$secondary['id'] ?? ($comparisonChosen ? '' : null)];
    $pageUrl = static fn ($params, $anchor = '') => $workspaceUrl.'?'.http_build_query($params+$base).$anchor;
    $sourceUrl = $annualView
        ? fn ($metric, $officer = null) => $pageUrl(['chart'=>$metric, 'person'=>$officer ?? $person]+$picks, '#rekap-kpi')
        : fn ($metric, $officer = null) => $pageUrl(['metric'=>$metric, 'officer'=>$officer]+$picks, '#sumber-realisasi');
    $monthSource = fn ($month, $id, $officer = null) => $pageUrl([
        'month'=>$month, 'period_view'=>'month', 'year'=>null, 'metric'=>$id, 'chart'=>$id, 'person'=>$officer ?? $person,
    ], '#sumber-realisasi');
    $credit = $roles->get('disbursement');
    $singleKpi = count($scoreboard['metrics']) === 1;
    $balanceDate = fn ($metric) => $annualView ? ($scoreboard['balance_dates'][$metric['id']] ?? null) : ($scoreboard['balance']['date'] ?? null);
    $targetCoverage = static fn ($stats) => $stats['people'] > 0
        ? 'Target terisi untuk '.$stats['targets'].' dari '.$stats['people'].' petugas' : 'Belum ada petugas pada periode ini';
    $achievementNote = static function ($score, $stats, $unit) use ($compactNumber) {
        if ($score['percent'] === null) {
            return match (true) {
                $stats['targets'] < $stats['people'] => 'Target tim belum lengkap',
                $score['actual'] === null => 'Realisasi belum tersedia',
                $score['target'] == 0 => 'Target bernilai nol',
                default => 'Capaian belum tersedia',
            };
        }
        return match (true) {
            $score['gap'] < 0 => 'Sisa target '.$compactNumber(-$score['gap'], $unit),
            $score['gap'] > 0 => 'Melampaui target '.$compactNumber($score['gap'], $unit),
            default => 'Target tercapai',
        };
    };
    $hasTrend = !$annualView && collect($points)->pluck('value')->unique()->count() > 1;
@endphp

@if($source)
    <section class="box kpi-box kpi-board-section" id="sumber-realisasi">
        <div class="kpi-heading">
            <div><h2>Sumber realisasi {{ $source['metric']->label }}</h2><p>{{ $team->name }} · {{ $periodLabel }} WITA</p></div>
            <a class="btn secondary" href="{{ $pageUrl($picks) }}">Tutup rincian</a>
        </div>
        @include('kpi.source-rows', ['reportLink' => fn ($report) => $workspaceUrl.'?'.http_build_query(['tab' => 'kegiatan', 'report' => $report])])
    </section>
@endif
@if(!$scoreboard['active'] || !$scoreboard['metrics'])
    <section class="box kpi-box kpi-board-section"><h2>{{ !$scoreboard['active'] ? 'KPI belum aktif' : 'Belum ada indikator aktif' }}</h2>
        <p>{{ $team->name }} · {{ $periodLabel }} WITA</p></section>
@else
    @include('panel.kpi.board-summary')

    <section class="kpi-board-section" id="grafik-kpi">
        <div class="kpi-heading kpi-visual-heading">
            <h2>Grafik pencapaian</h2>
            @unless($singleKpi)
                <form class="kpi-filters kpi-chart-filter" method="get" action="{{ $workspaceUrl }}#grafik-kpi">
                    @foreach(array_filter($base, fn ($value) => $value !== null) as $field=>$value)
                        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                    @endforeach
                    <label>Indikator
                        <select name="chart">
                            @foreach($scoreboard['metrics'] as $metric)
                                <option value="{{ $metric['id'] }}" @selected($chart['id'] === $metric['id'])>{{ $metric['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Pembanding
                        <select name="chart2">
                            <option value="">Satu indikator</option>
                            @foreach($scoreboard['metrics'] as $metric)
                                <option value="{{ $metric['id'] }}" @selected(($secondary['id'] ?? null) === $metric['id'])>{{ $metric['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="btn secondary">Terapkan</button>
                </form>
            @endunless
        </div>
        <div @class(['kpi-visual-grid', 'has-pair'=>$secondary, 'has-context'=>!$secondary])>
            @foreach(array_filter([$chart, $secondary]) as $indicator)
                @include('panel.kpi.comparison', ['indicator'=>$indicator])
            @endforeach
            @unless($secondary)
                <aside class="kpi-chart-card kpi-chart-context">
                    @if($hasTrend)
                        <h3>{{ $chart['method'] === 'balance' ? 'Tren posisi harian' : 'Tren realisasi harian' }}</h3>
                        @include('panel.kpi.trend')
                    @else
                        @php($status = $coverage[$chart['id']])
                        <h3>Status petugas</h3>
                        <p>{{ $chart['label'] }} · {{ $periodLabel }}</p>
                        <dl class="kpi-people-status">
                            <div><dt>Mencapai target</dt><dd>{{ $status['achieved'] }}</dd></div>
                            <div><dt>Di bawah target</dt><dd>{{ $status['comparable']-$status['achieved'] }}</dd></div>
                            <div><dt>Capaian belum tersedia</dt><dd>{{ $status['people']-$status['comparable'] }}</dd></div>
                        </dl>
                        @if($annualView)<a class="kpi-chart-detail" href="#rekap-kpi">Buka rekap per bulan</a>@endif
                        @if($status['people'] && !$annualView)<a class="kpi-chart-detail" href="#rincian-kpi">Buka rincian petugas</a>@endif
                    @endif
                </aside>
            @endunless
        </div>
        @if($secondary && $hasTrend)
            <details class="kpi-chart-card kpi-extra-trend">
                <summary>Tren harian {{ $chart['label'] }}</summary>
                @include('panel.kpi.trend')
            </details>
        @endif
    </section>
    @if($annualView)
        @include('panel.kpi.year-chart')
    @endif

    <div class="kpi-board-section kpi-board-details" id="rincian-kpi">
        @if($singleKpi && !$annualView && $credit && !$scoreboard['managed'] && !$roles->has('balance'))
            @include('panel.kpi.credit')
        @elseif($singleKpi || $detail || ($funding && !$roles->only(['tabungan','deposito','dpk','customers'])->count()) || (!$funding && !$credit))
            @include('panel.kpi.metric-table')
        @elseif($funding)
            @include('panel.kpi.funding-table')
        @else
            @include(!$annualView && !$scoreboard['managed'] && !$roles->has('balance') ? 'panel.kpi.credit' : 'panel.kpi.credit-table')
        @endif
    </div>
@endif
