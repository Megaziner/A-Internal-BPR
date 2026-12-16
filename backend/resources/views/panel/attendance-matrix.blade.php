@php
    $tableFilters = array_filter(['tab'=>'istirahat'] + $f, fn($value) => $value !== null);
    $closeUrl = $workspaceUrl.'?'.http_build_query($tableFilters + ['breaks_page'=>$breakRows->currentPage()]);
    $formatDay = fn ($date) => \Carbon\CarbonImmutable::parse($date, 'Asia/Makassar')->locale('id')->translatedFormat('d M Y');
    $formatTime = fn ($utc) => \App\Domain\AttendanceMatrix::time($utc) ?? '—';
    $state = fn ($row) => \App\Domain\AttendanceMatrix::status($row->work_date, $row->ended_at, $today);
    $duration = function ($row) {
        $seconds = \App\Domain\AttendanceMatrix::seconds($row->started_at, $row->ended_at);
        return $seconds === null ? '—' : \App\Domain\AttendanceMatrix::duration($seconds);
    };
@endphp
<section class="surface table-card attendance-report" aria-labelledby="bpr-break-heading">
    <div class="section-head">
        <div>
            <h2 id="bpr-break-heading">Rekap Istirahat</h2>
            <p>{{ $breakRows->total() }} sesi · {{ $breakOfficers }} petugas<br>{{ $formatDay($f['from']) }} @if($f['from'] !== $f['to']) – {{ $formatDay($f['to']) }} @endif WITA</p>
        </div>
        <a class="btn secondary" href="{{ url('operasi/rekap/istirahat').'?'.http_build_query(array_diff_key($tableFilters, ['tab'=>true])) }}">
            <span class="ico glyph-download" aria-hidden="true"></span>Unduh Excel Istirahat
        </a>
    </div>
    @if($breakRows->count())
        <table class="bpr-break-table" role="table" aria-labelledby="bpr-break-heading">
            <thead role="rowgroup">
                <tr role="row">
                    <th role="columnheader" scope="col">Petugas / Tim</th>
                    <th role="columnheader" scope="col">Mulai</th>
                    <th role="columnheader" scope="col">Selesai</th>
                    <th role="columnheader" scope="col">Durasi</th>
                    <th role="columnheader" scope="col">Status</th>
                </tr>
            </thead>
            @foreach($breakRows->getCollection()->groupBy('work_date') as $day => $sessions)
                <tbody role="rowgroup" class="bpr-break-day" aria-labelledby="bpr-break-{{ $day }}">
                    <tr role="row" class="bpr-break-date-row">
                        <th role="rowheader" scope="rowgroup" colspan="5" id="bpr-break-{{ $day }}">
                            <time datetime="{{ $day }}">{{ $formatDay($day) }}</time>
                        </th>
                    </tr>
                    @foreach($sessions as $record)
                        @php($status = $state($record))
                        <tr role="row" class="bpr-break-session" data-break-session="{{ $record->id }}">
                            <th role="rowheader" scope="row" class="bpr-break-person">
                                {{ $record->name }}<small class="subcell">{{ $record->team_name }}</small>
                            </th>
                            <td role="cell" class="num"><span class="bpr-break-mobile-label">Mulai</span>{{ $formatTime($record->started_at) }}</td>
                            <td role="cell" class="num"><span class="bpr-break-mobile-label">Selesai</span>{{ $formatTime($record->ended_at) }}</td>
                            <td role="cell" class="num"><span class="bpr-break-mobile-label">Durasi</span>{{ $duration($record) }}</td>
                            <td role="cell" class="bpr-break-status">
                                <div>
                                    <span @class(['bpr-pill', 'good'=>$status === 'complete', 'warn'=>$status === 'active', 'return'=>$status === 'unfinished'])>{{ $breakStatuses[$status] }}</span>
                                    <a class="bpr-break-detail-link"
                                       href="{{ $closeUrl.'&'.http_build_query(['break_session'=>$record->id]) }}"
                                       aria-label="Lihat detail {{ $record->name }}, {{ $formatDay($day) }}, {{ $formatTime($record->started_at) }}">
                                        Lihat detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    @else
        <p class="section-hint caption">
            {{ $breakDays ? 'Belum ada sesi istirahat sesuai filter yang dipilih.' : 'Tidak ada hari Senin–Jumat dalam rentang yang dipilih.' }}
        </p>
    @endif
    @if($breakEmptyDays)
        <details class="bpr-break-empty-days">
            <summary>{{ count($breakEmptyDays) }} tanggal tanpa sesi sesuai filter</summary>
            <ul>
                @foreach($breakEmptyDays as $day)
                    <li><time datetime="{{ $day }}">{{ $formatDay($day) }}</time></li>
                @endforeach
            </ul>
        </details>
    @endif
    @if($breakRows->hasPages())<div class="page-links">{{ $breakRows->links() }}</div>@endif
</section>
@if($breakDetail)
    <dialog class="bpr-review-sheet bpr-break-sheet" aria-labelledby="bpr-break-title" open
            x-data x-init="if ($el.showModal) { $el.removeAttribute('open'); $el.showModal(); }"
            x-on:cancel.prevent="window.location.assign($el.dataset.closeUrl)" data-close-url="{{ $closeUrl.'#bpr-break-'.$breakDetail->work_date }}">
        <div class="bpr-sheet-top"><span class="bpr-muted">Sesi istirahat</span><a href="{{ $closeUrl.'#bpr-break-'.$breakDetail->work_date }}" class="bpr-secondary" autofocus>Tutup</a></div>
        <h2 id="bpr-break-title">{{ $breakDetail->name }}</h2>
        <p class="bpr-muted">{{ $breakDetail->team_name }} · {{ $formatDay($breakDetail->work_date) }} WITA</p>
        <p class="bpr-sheet-status">{{ $breakStatuses[$state($breakDetail)] }} · Durasi {{ $duration($breakDetail) }}</p>
        <div class="bpr-break-photos">
            @foreach(['Mulai istirahat'=>[$breakDetail->started_at, $breakDetail->start_photo], 'Selesai istirahat'=>[$breakDetail->ended_at, $breakDetail->end_photo]] as $label => [$time, $photo])
                <figure class="bpr-break-photo">
                    <figcaption><strong>{{ $label }}</strong><span>{{ $formatTime($time) }}{{ $time ? ' WITA' : '' }}</span></figcaption>
                    @if($photo)
                        @php($photoUrl = url('operasi/istirahat/foto/'.$photo))
                        <a href="{{ $photoUrl }}" target="_blank" rel="noopener">
                            <img src="{{ $photoUrl }}" alt="Bukti {{ strtolower($label) }}" decoding="async">
                        </a>
                    @else
                        <p class="bpr-muted">{{ $time ? 'Foto bukti tidak tersedia.' : 'Jam selesai belum tercatat.' }}</p>
                    @endif
                </figure>
            @endforeach
        </div>
    </dialog>
@endif
