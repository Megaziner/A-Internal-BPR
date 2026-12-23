<section class="report" aria-labelledby="break-report-title">
    <header class="report-head">
        <h2 id="break-report-title">Rekap per Petugas</h2>
        <span class="result-count">{{ $breakRows->total() }} rekap harian</span>
    </header>
    @if($breakRows->count())
        <table class="recap-table" role="table" aria-label="Rekap harian istirahat petugas">
            <colgroup><col class="col-staff"><col class="col-sessions"><col class="col-duration"><col class="col-status"><col class="col-action"></colgroup>
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">Petugas / Tim</th>
                <th scope="col" role="columnheader">Sesi</th>
                <th scope="col" role="columnheader">Durasi selesai</th>
                <th scope="col" role="columnheader">Status</th>
                <th scope="col" role="columnheader">Detail</th>
            </tr></thead>
            @foreach($breakRows->getCollection()->groupBy('date', true) as $day => $groups)
                <tbody role="rowgroup" aria-labelledby="bpr-break-{{ $day }}">
                    <tr class="day-head" role="row"><th scope="rowgroup" colspan="5" role="rowheader" id="bpr-break-{{ $day }}">
                        <div class="day-title">
                            <span class="day-name"><svg class="icon" aria-hidden="true"><use href="#break-i-calendar"/></svg>
                                <time datetime="{{ $day }}">{{ $date($day)->translatedFormat('l, j F Y') }}</time></span>
                            <span class="day-count">{{ $groups->sum(fn ($group) => count($group['sessions'])) }} sesi</span>
                        </div>
                    </th></tr>
                    @foreach($groups as $key => $group)
                        @php
                            $target = 'break-sessions-'.$key;
                            $count = count($group['sessions']);
                            $state = $group['running'] ? 'active' : ($group['finished'] < $count ? 'unfinished' : 'complete');
                            $expanded = $breakDetail && collect($group['sessions'])->contains('id', $breakDetail['id']);
                            $badge = $group['team'] === 'Kredit' ? 'KR' : $group['team'];
                        @endphp
                        <tr @class(['summary-row','open' => $expanded]) role="row">
                            <td class="cell-staff" role="cell">
                                <div class="person" data-team="{{ $group['team'] }}">
                                    <span class="person-icon" aria-hidden="true">{{ mb_substr($badge, 0, 3) }}</span>
                                    <span><strong>{{ $group['name'] }}</strong><small>{{ $group['team'] }}</small></span>
                                </div>
                            </td>
                            <td class="cell-sessions" role="cell"><span class="mobile-label">Jumlah sesi</span>{{ $count }}</td>
                            <td class="cell-duration" role="cell"><span class="mobile-label">Durasi selesai</span>{{ $group['finished'] ? $duration($group['seconds']) : '—' }}</td>
                            <td class="cell-status" role="cell"><span @class(['status', 'running' => $state === 'active', 'unfinished' => $state === 'unfinished'])>{{ $breakStatuses[$state] }}</span></td>
                            <td class="cell-action" role="cell">
                                <button class="view-sessions" type="button" aria-expanded="{{ $expanded ? 'true' : 'false' }}" aria-controls="{{ $target }}"
                                    data-break-sessions aria-label="{{ $expanded ? 'Tutup' : 'Lihat' }} sesi {{ $group['name'] }}, {{ $date($day)->translatedFormat('j F Y') }}">
                                    <span>{{ $expanded ? 'Tutup sesi' : 'Lihat sesi' }}</span><svg class="icon" aria-hidden="true"><use href="#break-i-chevron"/></svg>
                                </button>
                            </td>
                        </tr>
                        <tr class="session-detail" id="{{ $target }}" role="row" @if(!$expanded) hidden @endif>
                            <td colspan="5" role="cell">
                                <div class="session-box">
                                    <table class="sessions" role="table" aria-label="Detail sesi {{ $group['name'] }}">
                                        <thead role="rowgroup"><tr role="row"><th scope="col">Sesi ke</th><th scope="col">Mulai</th><th scope="col">Selesai</th><th scope="col">Durasi</th><th scope="col">Status</th><th scope="col">Foto</th></tr></thead>
                                        <tbody role="rowgroup">
                                            @foreach($group['sessions'] as $session)
                                                <tr role="row" data-break-session="{{ $session['id'] }}">
                                                    <td role="cell"><span class="sr-only">Sesi ke </span>{{ $session['number'] }}</td>
                                                    <td role="cell" class="time"><span class="mobile-label">Mulai</span>{{ $session['start'] }}</td>
                                                    <td role="cell" class="time"><span class="mobile-label">Selesai</span>{{ $session['end'] ?? '—' }}</td>
                                                    <td role="cell" class="time"><span class="mobile-label">Durasi</span>{{ $duration($session['seconds']) }}</td>
                                                    <td role="cell"><span @class(['status', 'running' => $session['state'] === 'active', 'unfinished' => $session['state'] === 'unfinished'])>{{ $session['status'] }}</span></td>
                                                    <td role="cell">
                                                        @if($session['start_photo'] || $session['end_photo'])
                                                            <a class="view-sessions photo-action" href="{{ $closeUrl.'&'.http_build_query(['break_session' => $session['id']]) }}"
                                                                data-break-photo data-name="{{ $session['name'] }}" data-meta="{{ $session['team'] }} · {{ $date($day)->translatedFormat('j F Y') }} · Sesi {{ $session['number'] }}"
                                                                data-start="{{ $session['start'] }}" data-end="{{ $session['end'] }}"
                                                                data-start-photo="{{ $session['start_photo'] ? url('operasi/istirahat/foto/'.$session['start_photo']) : '' }}"
                                                                data-end-photo="{{ $session['end_photo'] ? url('operasi/istirahat/foto/'.$session['end_photo']) : '' }}"
                                                                aria-label="Lihat Foto sesi {{ $session['number'] }}, {{ $session['name'] }}">Lihat Foto</a>
                                                            @foreach($session['photo_metadata'] as $side => $metadata)
                                                                <template data-break-metadata="{{ $side }}">
                                                                    @include('panel.evidence-metadata', $metadata)
                                                                </template>
                                                            @endforeach
                                                        @else
                                                            <span aria-label="Foto tidak tersedia">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    @else
        <div class="empty">
            <h3>Tidak ada sesi pada filter ini</h3>
            <p>Pilih periode, tim, petugas, atau status lain.</p>
            <a class="button" href="{{ $resetUrl }}">Reset filter</a>
        </div>
    @endif
    @if($breakRows->hasPages())
        <nav class="pagination" aria-label="Halaman rekap">
            @if($breakRows->previousPageUrl())<a class="button" href="{{ $breakRows->previousPageUrl() }}">Sebelumnya</a>@else<span></span>@endif
            <span class="result-count">{{ $breakRows->currentPage() }} / {{ $breakRows->lastPage() }}</span>
            @if($breakRows->nextPageUrl())<a class="button" href="{{ $breakRows->nextPageUrl() }}">Berikutnya</a>@else<span></span>@endif
        </nav>
    @endif
</section>
<p class="page-note">Periode {{ $periodLabel }} WITA.</p>
