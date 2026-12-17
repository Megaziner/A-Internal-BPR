@php
    $focusSummary = $singleKpi || count($cards) <= 1;
    $focusMetric = $cards[0] ?? $chart;
@endphp
<section class="kpi-board-summary" aria-label="Ringkasan KPI" data-kpi-summary="{{ $focusSummary ? 'focus' : 'overview' }}">
    @if($focusSummary)
        @php($stats = $coverage[$focusMetric['id']])
        @php($score = $scoreboard['totals'][$focusMetric['id']])
        @php($amount = $score['target'] ?? ($stats['targets'] ? $stats['target_sum'] : null))
        <div class="kpi-summary-label">
            <h2>{{ $focusMetric['label'] }}</h2>
            @if($focusMetric['method'] === 'balance' && $balanceDate($focusMetric))
                <span class="kpi-roster-label">Posisi {{ $balanceDate($focusMetric) }}</span>
            @endif
        </div>
        <div class="kpi-summary-grid" style="--kpi-card-count:3">
            <article class="kpi-summary-tile is-highlight">
                <h3>{{ $focusMetric['method'] === 'balance' ? 'Posisi terakhir' : 'Realisasi' }}</h3>
                <div class="kpi-summary-amount" title="{{ $number($score['actual'], $focusMetric['unit']) }}">{{ $compactNumber($score['actual'], $focusMetric['unit']) }}</div>
                @if($score['actual'] !== null)
                    <a class="kpi-summary-note" href="{{ $sourceUrl($focusMetric['id']) }}">{{ $annualView ? 'Lihat rekap bulanan' : 'Lihat sumber realisasi' }}</a>
                @else
                    <span class="kpi-summary-note">Realisasi belum tersedia</span>
                @endif
            </article>
            <article class="kpi-summary-tile">
                <h3>Target {{ $annualView ? 'tahunan' : 'bulanan' }}</h3>
                <div class="kpi-summary-amount" title="{{ $number($amount, $focusMetric['unit']) }}">{{ $amount === null ? 'Belum diatur' : $compactNumber($amount, $focusMetric['unit']) }}</div>
                <span @class(['kpi-summary-note', 'kpi-summary-warning' => $stats['targets'] < $stats['people']])>{{ $targetCoverage($stats) }}</span>
            </article>
            <article class="kpi-summary-tile">
                <h3>Capaian</h3>
                <div class="kpi-summary-amount">{{ $percent($score['percent']) }}</div>
                <span class="kpi-summary-note">{{ $achievementNote($score, $stats, $focusMetric['unit']) }}</span>
            </article>
        </div>
    @else
        <div class="kpi-summary-grid" style="--kpi-card-count:{{ count($cards) }}">
            @foreach($cards as $metric)
                @php($score = $scoreboard['totals'][$metric['id']])
                @php($stats = $coverage[$metric['id']])
                <article @class(['kpi-summary-tile', 'is-highlight' => $metric['id'] === ($roles->get($funding ? 'dpk' : 'disbursement')['id'] ?? null)])>
                    <div class="kpi-summary-label">
                        <h3>{{ $metric['label'] }}</h3>
                        @if($score['percent'] !== null)<span class="kpi-value-tag">{{ $percent($score['percent']) }}</span>@endif
                    </div>
                    <div class="kpi-summary-amount" title="{{ $number($score['actual'], $metric['unit']) }}">
                        @if($score['actual'] !== null)
                            <a href="{{ $sourceUrl($metric['id']) }}" aria-label="Sumber realisasi {{ $metric['label'] }}">{{ $compactNumber($score['actual'], $metric['unit']) }}</a>
                        @else —
                        @endif
                    </div>
                    <span class="kpi-summary-note">
                        @if($score['target'] !== null)Target {{ $compactNumber($score['target'], $metric['unit']) }}
                        @elseif($stats['targets']){{ $targetCoverage($stats) }}
                        @else Target belum diatur
                        @endif
                    </span>
                    @if($metric['method'] === 'balance' && $balanceDate($metric))
                        <span class="kpi-summary-note">Posisi {{ $balanceDate($metric) }}</span>
                    @elseif($score['gap'] !== null)
                        <span class="kpi-summary-note">{{ $achievementNote($score, $stats, $metric['unit']) }}</span>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
