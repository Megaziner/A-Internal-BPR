@php
    $number = static fn ($value, $unit) => $value === null
        ? '—'
        : ($unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    $percent = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.').'%';
    $kpiUrl = $workspaceUrl.'?'.http_build_query(['tab' => 'kpi', 'team_id' => $team->id, 'month' => $kpiMonth]);
    $sourceUrl = fn ($metric, $officer = null) => $kpiUrl.'&'.http_build_query(array_filter([
        'metric' => $metric, 'officer' => $officer,
    ])).'#sumber-realisasi';
    $credit = collect($scoreboard['metrics'])->firstWhere('method', 'disbursement');
    $hasDpk = isset($scoreboard['totals']['dpk']);
@endphp
@if($source)
    <section class="box kpi-box" id="sumber-realisasi">
        <div class="kpi-heading">
            <h2>Sumber realisasi {{ $source['metric']->label }}</h2>
            <a class="btn secondary" href="{{ $kpiUrl }}">Tutup rincian</a>
        </div>
        @include('kpi.source-rows', ['reportLink' => fn ($report) => $workspaceUrl.'?'.http_build_query(['tab' => 'kegiatan', 'report' => $report])])
    </section>
@endif
@if(!$scoreboard['active'] || !$scoreboard['metrics'])
    <section class="box kpi-box">
        <h2>{{ !$scoreboard['active'] ? 'KPI belum aktif' : 'Belum ada indikator aktif' }}</h2>
        <p>{{ $team->name }} · {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }} WITA</p>
    </section>
@else
    <section class="box kpi-box">
        <div class="kpi-heading">
            <div><h2>{{ $hasDpk ? 'Papan Pencapaian DPK' : ($credit ? 'Target dan Realisasi Kredit' : 'Target vs realisasi tim') }}</h2><p>{{ $team->name }} · {{ \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y') }} WITA</p></div>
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
                        @if($metric['method'] === 'disbursement')
                            <div><dt>Sisa target</dt><dd>{{ $number($score['gap'] === null ? null : max(0, -$score['gap']), $metric['unit']) }}</dd></div>
                        @else
                            <div><dt>Selisih</dt><dd>{{ $number($score['gap'], $metric['unit']) }}</dd></div>
                        @endif
                    </dl>
                    <div class="kpi-bars" aria-hidden="true">
                        <span><i style="width:{{ 100 * ($score['target'] ?? 0) / $scale }}%"></i></span>
                        <span><i style="width:{{ 100 * max(0, $score['actual']) / $scale }}%"></i></span>
                    </div>
                    @if($score['target'] === null && $scoreboard['rows'] && !in_array($metric['method'], ['customers', 'loan_count'], true))
                        <small>Target petugas belum lengkap.</small>
                    @endif
                    <a class="kpi-source-link" href="{{ $sourceUrl($metric['id']) }}">Lihat sumber realisasi</a>
                </article>
            @endforeach
        </div>
    </section>

    @if($credit)
        @include('panel.kpi.credit')
    @endif

    <section class="box kpi-box">
        <div class="kpi-heading"><div><h2>Top 5 petugas</h2><p>Berdasarkan pencapaian {{ $scoreboard['rank_metric']['label'] }}.</p></div></div>
        @if($scoreboard['ranking'])
            @if($hasDpk)
                @include('panel.kpi.funding-top')
            @else
                <ol class="kpi-ranking">
                @foreach($scoreboard['ranking'] as $entry)
                    <li><span class="kpi-rank-number">{{ $loop->iteration }}</span><strong>{{ $entry['name'] }}</strong>
                        <span>{{ $number($entry['actual'], $scoreboard['rank_metric']['unit']) }}</span>
                        <span class="kpi-status">{{ $percent($entry['percent']) }}</span></li>
                @endforeach
                </ol>
            @endif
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
                            <a class="kpi-source-link" href="{{ $sourceUrl($metric['id'], $row['id']) }}">Lihat sumber realisasi</a>
                        </div>
                    @endforeach
                </div>
            </details>
        @empty
            <p>Belum ada petugas untuk periode ini.</p>
        @endforelse
    </section>
@endif
