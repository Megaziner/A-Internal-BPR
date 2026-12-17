@php
    $number = static fn ($value, $unit) => $value === null ? '—'
        : ($unit === 'Rp' ? 'Rp' : '').number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    $percent = static fn ($value) => $value === null ? '—' : number_format($value, 2, ',', '.').'%';
    $periodLabel = \Carbon\CarbonImmutable::parse($kpiMonth.'-01')->locale('id')->translatedFormat('F Y');
    $base = ['tab' => 'kpi', 'team_id' => $team->id, 'month' => $kpiMonth, 'person' => $person, 'chart' => $chart['id'] ?? null];
    $kpiUrl = $workspaceUrl.'?'.http_build_query($base);
    $sourceUrl = fn ($metric, $officer = null) => $workspaceUrl.'?'.http_build_query(
        ['metric' => $metric, 'officer' => $officer] + $base
    ).'#sumber-realisasi';
    $credit = collect($scoreboard['metrics'])->firstWhere('method', 'disbursement');
    $scopeLabel = $person ? $members->firstWhere('id', $person)->name : 'Semua petugas';
@endphp
@if($source)
    <section class="box kpi-box" id="sumber-realisasi">
        <div class="kpi-heading">
            <div><h2>Sumber realisasi {{ $source['metric']->label }}</h2><p>{{ $team->name }} · {{ $periodLabel }} WITA</p></div>
            <a class="btn secondary" href="{{ $kpiUrl }}">Tutup rincian</a>
        </div>
        @include('kpi.source-rows', ['reportLink' => fn ($report) => $workspaceUrl.'?'.http_build_query(['tab' => 'kegiatan', 'report' => $report])])
    </section>
@endif
@if(!$scoreboard['active'] || !$scoreboard['metrics'])
    <section class="box kpi-box">
        <h2>{{ !$scoreboard['active'] ? 'KPI belum aktif' : 'Belum ada indikator aktif' }}</h2>
        <p>{{ $team->name }} · {{ $periodLabel }} WITA</p>
    </section>
@else
    <section class="box kpi-box">
        <div class="kpi-heading">
            <div><h2>Capaian {{ $team->name }}</h2><p>{{ $periodLabel }} WITA · {{ $scopeLabel }}</p></div>
            <span class="kpi-status">{{ count($scoreboard['rows']) }} petugas</span>
        </div>
        <div class="kpi-cards kpi-summary">
            @foreach($scoreboard['metrics'] as $metric)
                @php($score = $scoreboard['totals'][$metric['id']])
                <article @class(['kpi-card', 'kpi-total' => $chart['id'] === $metric['id']])>
                    <div class="kpi-heading"><h3>{{ $metric['label'] }}</h3><span class="kpi-status">{{ $percent($score['percent']) }}</span></div>
                    <div class="kpi-hero-value">{{ $number($score['actual'], $metric['unit']) }}
                        @if($metric['unit'] !== 'Rp' && $score['actual'] !== null)<span>{{ $metric['unit'] }}</span>@endif
                    </div>
                    <dl class="kpi-figures">
                        <div><dt>Target</dt><dd>{{ $number($score['target'], $metric['unit']) }}</dd></div>
                        <div><dt>Sisa target</dt><dd>{{ $number($score['gap'] === null ? null : max(0, -$score['gap']), $metric['unit']) }}</dd></div>
                    </dl>
                    @if($metric['method'] === 'balance')
                        @if($scoreboard['balance']['date'])
                            <small>Posisi {{ $scoreboard['balance']['date'] }} WITA · {{ count($scoreboard['balance']['amounts']) }} dari {{ count($scoreboard['rows']) }} petugas</small>
                        @else
                            <small>Posisi belum diimpor untuk bulan ini.</small>
                        @endif
                    @endif
                    <a class="kpi-source-link" href="{{ $sourceUrl($metric['id']) }}">Lihat sumber realisasi</a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="box kpi-box" id="grafik-kpi">
        <div class="kpi-heading">
            <div><h2>Grafik pencapaian</h2><p>{{ $chart['label'] }} · {{ $periodLabel }}</p></div>
            <form class="kpi-filters kpi-chart-filter" method="get" action="{{ $workspaceUrl }}#grafik-kpi">
                <input type="hidden" name="tab" value="kpi"><input type="hidden" name="team_id" value="{{ $team->id }}">
                <input type="hidden" name="month" value="{{ $kpiMonth }}">
                <label>Indikator
                    <select name="chart">
                        @foreach($scoreboard['metrics'] as $metric)
                            <option value="{{ $metric['id'] }}" @selected($chart['id'] === $metric['id'])>{{ $metric['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Petugas
                    <select name="person">
                        <option value="">Semua petugas</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}" @selected((int) $member->id === $person)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn secondary">Terapkan filter</button>
            </form>
        </div>
        @include('panel.kpi.charts')
    </section>

    @if($credit && !$scoreboard['managed'])
        @include('panel.kpi.credit')
    @endif

    @if($person === null && $scoreboard['ranking'])
        <section class="box kpi-box">
            <div><h2>Top 5 petugas</h2><p>Urut berdasarkan capaian {{ $scoreboard['rank_metric']['label'] }}.</p></div>
            <ol class="kpi-ranking">
                @foreach($scoreboard['ranking'] as $entry)
                    <li>
                        <span class="kpi-rank-number">{{ $loop->iteration }}</span><strong>{{ $entry['name'] }}</strong>
                        <a href="{{ $sourceUrl($scoreboard['rank_metric']['id'], $entry['id']) }}">{{ $number($entry['actual'], $scoreboard['rank_metric']['unit']) }}</a>
                        <span class="kpi-status">{{ $percent($entry['percent']) }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="box kpi-box">
        <div><h2>Capaian per petugas</h2><p>Pilih angka realisasi untuk memeriksa data sumber.</p></div>
        <div class="kpi-table-scroll" tabindex="0" aria-label="Capaian per petugas">
            <table class="kpi-table kpi-officers">
                <thead><tr><th scope="col">Petugas</th>
                    @foreach($scoreboard['metrics'] as $metric)<th scope="col">{{ $metric['label'] }}</th>@endforeach
                </tr></thead>
                <tbody>
                    @forelse($scoreboard['rows'] as $row)
                        <tr>
                            <th scope="row">{{ $row['name'] }}</th>
                            @foreach($scoreboard['metrics'] as $metric)
                                @php($score = $row['values'][$metric['id']])
                                <td><a href="{{ $sourceUrl($metric['id'], $row['id']) }}"
                                    aria-label="{{ $metric['label'] }} untuk {{ $row['name'] }}">{{ $number($score['actual'], $metric['unit']) }}</a>
                                    <small>Target {{ $number($score['target'], $metric['unit']) }} · {{ $percent($score['percent']) }}</small>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ 1 + count($scoreboard['metrics']) }}">Belum ada petugas untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
