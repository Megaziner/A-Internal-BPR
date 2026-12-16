<section class="surface table-card">
    <div class="section-head">
        <div>
            <h2>{{ $tab === 'ringkasan' ? 'Kegiatan terbaru' : 'Daftar laporan kegiatan' }}</h2>
            <p>{{ $reports->total() }} laporan · {{ $f['from'] === $f['to'] ? $f['from'] : $f['from'].' – '.$f['to'] }} WITA</p>
        </div>
        @if($tab === 'ringkasan')
            <a class="btn secondary small" href="{{ $workspaceUrl.'?'.http_build_query(['tab' => 'kegiatan'] + $f) }}">Semua laporan</a>
        @endif
    </div>
    <div class="table-box" tabindex="0" aria-label="Tabel laporan kegiatan">
        <table class="report-table">
            <thead><tr><th scope="col">Petugas</th><th scope="col">Tim</th><th scope="col">Kegiatan</th><th scope="col">Bukti</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Tindakan</span></th></tr></thead>
            <tbody>
                @forelse($reports as $report)
                    @php
                        $name = $staff->firstWhere('id', $report->user_id)?->name ?? 'Petugas #'.$report->user_id;
                        $proof = $proofByReport->get($report->id, 'Tanpa lampiran');
                        $reportUrl = $workspaceUrl.'?'.http_build_query(['tab' => $tab, 'report' => $report->id, 'reports_page' => $reports->currentPage()] + $f);
                    @endphp
                    <tr>
                        <td><div class="person"><span class="avatar blue" aria-hidden="true">{{ $initials($name) }}</span><strong>{{ $name }}</strong></div></td>
                        <td>{{ $teams->firstWhere('id', $report->team_id)?->name ?? '—' }}</td>
                        <td><span class="cell-heading">{{ $types->firstWhere('id', $report->type_id)?->label ?? 'Kegiatan' }}</span><small class="subcell">{{ \Carbon\CarbonImmutable::parse($report->work_date, 'Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}</small></td>
                        <td><span @class(['bpr-pill', 'good' => $proof === 'Kamera · GPS', 'warn' => str_contains($proof, 'GPS') && $proof !== 'Kamera · GPS'])>{{ $proof }}</span></td>
                        <td><span @class(['bpr-pill', 'good' => $report->status === 'Tercatat', 'return' => $report->status === 'Perlu revisi'])>{{ $report->status }}</span></td>
                        <td class="right"><a class="btn secondary small bpr-review-link" href="{{ $reportUrl }}">Lihat detail<span class="sr-only"> laporan {{ $name }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada laporan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reports->hasPages())<div class="page-links">{{ $reports->appends(['report' => null])->links() }}</div>@endif
</section>
@if($detail)
    @php
        $closeUrl = $workspaceUrl.'?'.http_build_query(['tab' => $tab, 'reports_page' => $reports->currentPage()] + $f);
    @endphp
    <dialog class="bpr-review-sheet" aria-labelledby="bpr-review-title" open
            x-data x-init="if ($el.showModal) { $el.removeAttribute('open'); $el.showModal(); }"
            x-on:cancel.prevent="window.location.assign($el.dataset.closeUrl)" data-close-url="{{ $closeUrl }}">
        <div class="bpr-sheet-top">
            <span class="bpr-muted">Laporan kegiatan</span>
            <a href="{{ $closeUrl }}" class="bpr-secondary" autofocus>Tutup</a>
        </div>
        <h2 id="bpr-review-title">{{ $detail['label'] }}</h2>
        <p class="bpr-muted">
            {{ $staff->firstWhere('id', $detail['user_id'])?->name ?? 'Petugas #'.$detail['user_id'] }}
            · {{ $teams->firstWhere('id', $detail['team_id'])?->name ?? '—' }}
            · {{ $detail['work_date'] }} WITA
        </p>
        <p class="bpr-sheet-status"><span @class(['bpr-pill', 'good' => $detail['status'] === 'Tercatat', 'return' => $detail['status'] === 'Perlu revisi'])>{{ $detail['status'] }}</span></p>
        @foreach($detail['revisions'] as $v)
            <details class="bpr-revision" @if($loop->first) open @endif>
                <summary>Versi {{ $v->version }} · {{ $v->decision ?? 'Tercatat' }}</summary>
                @include('panel.review-proof')
                <dl class="bpr-fields">
                    @foreach($v->fields as $field)
                        @if(array_key_exists($field['key'], $v->payload))
                            <div><dt>{{ $field['label'] }}</dt><dd>{{ $v->payload[$field['key']] }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                @if($v->decision)<p>{{ $v->decision }} · {{ $v->note }}</p>@endif
            </details>
        @endforeach
    </dialog>
@endif
