@php
    $number = static fn ($value, $unit) => $value === null
        ? '—'
        : ($unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    $percent = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.').'%';
@endphp
@if(!$scoreboard['active'] || !$scoreboard['metrics'])
    <section class="box kpi-box">
        <h2>{{ !$scoreboard['active'] ? 'KPI belum aktif' : 'Belum ada indikator aktif' }}</h2>
        <p>{{ $team->name }} · {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }} WITA</p>
    </section>
@else
    <section class="box kpi-box">
        <div class="kpi-heading">
            <div><h2>Target vs realisasi tim</h2><p>{{ $team->name }} · {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }} WITA</p></div>
            <span class="kpi-status">{{ count($scoreboard['rows']) }} petugas</span>
        </div>
        <div class="kpi-cards">
            @foreach($scoreboard['metrics'] as $metric)
                @php
                    $score = $scoreboard['totals'][$metric['id']];
                    $scale = max(1, $score['target'] ?? 0, $score['actual']);
                @endphp
                <article class="kpi-card @if($metric['id'] === 'dpk') kpi-total @endif">
                    <div class="kpi-heading"><strong>{{ $metric['label'] }}</strong><span class="kpi-status">{{ $percent($score['percent']) }}</span></div>
                    <dl class="kpi-figures">
                        <div><dt>Target</dt><dd>{{ $number($score['target'], $metric['unit']) }}</dd></div>
                        <div><dt>Realisasi</dt><dd>{{ $number($score['actual'], $metric['unit']) }}</dd></div>
                        <div><dt>Selisih</dt><dd>{{ $number($score['gap'], $metric['unit']) }}</dd></div>
                    </dl>
                    <div class="kpi-bars" aria-hidden="true">
                        <span><i style="width:{{ 100 * ($score['target'] ?? 0) / $scale }}%"></i></span>
                        <span><i style="width:{{ 100 * max(0, $score['actual']) / $scale }}%"></i></span>
                    </div>
                    @if($score['target'] === null && $scoreboard['rows'])
                        <small>Target petugas belum lengkap.</small>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <section class="box kpi-box">
        <div class="kpi-heading"><div><h2>Top 5 petugas</h2><p>Berdasarkan pencapaian {{ $scoreboard['rank_metric']['label'] }}.</p></div></div>
        @if($scoreboard['ranking'])
            <ol class="kpi-ranking">
                @foreach($scoreboard['ranking'] as $entry)
                    <li><span class="kpi-rank-number">{{ $loop->iteration }}</span><strong>{{ $entry['name'] }}</strong>
                        <span>{{ $number($entry['actual'], $scoreboard['rank_metric']['unit']) }}</span>
                        <span class="kpi-status">{{ $percent($entry['percent']) }}</span></li>
                @endforeach
            </ol>
        @else
            <p>Ranking muncul setelah ada petugas dengan target lengkap dan lebih dari nol.</p>
        @endif
    </section>

    <section class="box kpi-box">
        <h2>Capaian per petugas</h2>
        @forelse($scoreboard['rows'] as $row)
            <details class="kpi-details">
                <summary><strong>{{ $row['name'] }}</strong>
                    <span>{{ $scoreboard['rank_metric']['label'] }} · {{ $percent($row['values'][$scoreboard['rank_metric']['id']]['percent']) }}</span>
                </summary>
                <div class="kpi-detail-body kpi-cards">
                    @foreach($scoreboard['metrics'] as $metric)
                        @php($score = $row['values'][$metric['id']])
                        <div class="kpi-card">
                            <div class="kpi-heading"><strong>{{ $metric['label'] }}</strong><span class="kpi-status">{{ $percent($score['percent']) }}</span></div>
                            <dl class="kpi-figures">
                                <div><dt>Target</dt><dd>{{ $number($score['target'], $metric['unit']) }}</dd></div>
                                <div><dt>Realisasi</dt><dd>{{ $number($score['actual'], $metric['unit']) }}</dd></div>
                                <div><dt>Selisih</dt><dd>{{ $number($score['gap'], $metric['unit']) }}</dd></div>
                            </dl>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <p>Belum ada petugas untuk periode ini.</p>
        @endforelse
    </section>
@endif
