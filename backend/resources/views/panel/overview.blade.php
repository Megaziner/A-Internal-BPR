<div class="overview-stats" aria-label="Ringkasan kegiatan dan istirahat">
    @foreach($overviewStats as [$_icon, $label, $value, $description])
        <section class="surface metric">
            <div class="metric-top">
                <h2 class="metric-title">{{ $label }}</h2>
                <span class="tile {{ ['', 'green', 'green', 'warm'][$loop->index] }}">
                    <span class="ico glyph-{{ ['clock-3','circle-check','clipboard-check','circle-alert'][$loop->index] }}" aria-hidden="true"></span>
                </span>
            </div>
            <p class="metric-number">{{ number_format($value, 0, ',', '.') }}</p>
            <p class="metric-note">{{ $description }}</p>
        </section>
    @endforeach
</div>
<div class="insights">
    <section class="surface pad">
        <div class="section-head">
            <div><h2>Sesi istirahat per tim</h2><p>Sesi selesai dibandingkan seluruh sesi.</p></div>
            <a class="btn text small" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>'istirahat']+$f) }}">Lihat rekap</a>
        </div>
        @forelse($overviewTeams->where('total','>',0) as $team)
            @php $percent = (int)round(100 * $team['closed'] / $team['total']); @endphp
            <div class="chart-line">
                <div class="chart-title"><strong>{{ $team['name'] }}</strong><span>{{ $team['closed'] }} dari {{ $team['total'] }} selesai <b>· {{ $percent }}%</b></span></div>
                <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="Sesi selesai tim {{ $team['name'] }}"><span style="width:{{ $percent }}%"></span></div>
            </div>
        @empty
            <p class="caption">Belum ada sesi istirahat pada periode ini.</p>
        @endforelse
    </section>
    <section class="surface pad">
        <div class="section-head"><div><h2>Status bukti kegiatan</h2><p>Berdasarkan laporan terbaru di bawah.</p></div></div>
        @php
            $visible = $reports->count();
            $gps = $overviewProofCounts->get('Kamera · GPS',0);
            $waiting = $overviewProofCounts->get('Kamera · GPS lemah',0) + $overviewProofCounts->get('Kamera · tanpa GPS',0);
            $others = $proofByReport->count() - $gps - $waiting;
            $proofs = [
                ['Kamera · GPS','#258775',$gps],['GPS belum siap','#c78e43',$waiting],
                ['Lampiran lain','#5480a4',$others],['Tanpa lampiran','#9daebc',$visible-$proofByReport->count()],
            ];
            $stops = [];
            $previous = 0;
            foreach ($proofs as [$label,$color,$count]) {
                if (!$count) continue;
                $end = $previous + 100*$count/$visible;
                $stops[] = $color.' '.$previous.'% '.$end.'%';
                $previous = $end;
            }
        @endphp
        <div class="evidence-grid">
            <div class="ring" aria-hidden="true" style="background:{{ $stops?'conic-gradient('.implode(',',$stops).')':'#e8edf2' }}">
                <div><strong>{{ $visible }}</strong><small>laporan</small></div>
            </div>
            <div class="legend">
                @foreach($proofs as [$label,$color,$count])
                    @continue($label==='Tanpa lampiran'&&!$count)
                    <div class="legend-row"><span class="legend-dot" style="--swatch:{{ $color }}" aria-hidden="true"></span><span>{{ $label }}</span><strong>{{ $count }}</strong></div>
                @endforeach
            </div>
        </div>
    </section>
</div>
