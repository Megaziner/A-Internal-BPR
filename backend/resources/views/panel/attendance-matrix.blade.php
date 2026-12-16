@php
    $tableFilters = array_filter(['tab' => 'istirahat'] + $f, fn ($value) => $value !== null && $value !== '');
    $closeUrl = $workspaceUrl.'?'.http_build_query($tableFilters + ['breaks_page' => $breakRows->currentPage()]);
    $resetUrl = $workspaceUrl.'?tab=istirahat';
    $exportUrl = url('operasi/rekap/istirahat').'?'.http_build_query(array_diff_key($tableFilters, ['tab' => true]));
    $date = fn ($day) => \Carbon\CarbonImmutable::parse($day, 'Asia/Makassar')->locale('id');
    $from = $date($f['from']);
    $to = $date($f['to']);
    $periodLabel = $f['from'] === $f['to'] ? $to->translatedFormat('j F Y') :
        ($from->format('Y-m') === $to->format('Y-m') ? $from->day.'–'.$to->translatedFormat('j F Y') :
            $from->translatedFormat('j F Y').' – '.$to->translatedFormat('j F Y'));
    $duration = fn ($seconds) => $seconds === null ? '—' : \App\Domain\AttendanceMatrix::duration($seconds);
@endphp
<link rel="stylesheet" href="{{ asset('css/bpr-rekap-istirahat.css').'?v=0.13.1' }}">
<script src="{{ asset('js/bpr-rekap-istirahat.js').'?v=0.13.0' }}" defer></script>
<div class="bpr-break-recap">
    @include('panel.breaks.icons')
    <div class="page-head">
        <h1>Rekap Istirahat</h1>
        @if($breakTotals['count'])
            <a class="button primary" href="{{ $exportUrl }}"><svg class="icon" aria-hidden="true"><use href="#break-i-download"/></svg> Unduh Excel</a>
        @else
            <button class="button primary" type="button" disabled><svg class="icon" aria-hidden="true"><use href="#break-i-download"/></svg> Unduh Excel</button>
        @endif
    </div>
    @if(session('notice'))<p class="page-note" role="status">{{ session('notice') }}</p>@endif
    @if($errors->any())<div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    <form method="get" action="{{ $workspaceUrl }}" class="recap-filters" id="break-filters" aria-label="Filter rekap istirahat">
        <input type="hidden" name="tab" value="istirahat">
        <div class="recap-field">
            <span class="field-title" id="break-period-label">Periode</span>
            <details class="period-menu" id="break-period-menu">
                <summary class="date-trigger" aria-labelledby="break-period-label break-period-text">
                    <svg class="icon" aria-hidden="true"><use href="#break-i-calendar"/></svg>
                    <span id="break-period-text">{{ $periodLabel }}</span><svg class="icon chevron" aria-hidden="true"><use href="#break-i-chevron"/></svg>
                </summary>
                <div class="date-panel">
                    <div class="date-fields">
                        <label class="recap-field"><span class="field-title">Mulai</span><input name="from" class="control" type="date" value="{{ $f['from'] }}" required></label>
                        <label class="recap-field"><span class="field-title">Sampai</span><input name="to" class="control" type="date" value="{{ $f['to'] }}" required></label>
                    </div>
                    <input type="hidden" name="weekdays" value="0">
                    <label class="weekday-choice"><input type="checkbox" name="weekdays" value="1" @checked($f['weekdays'])> Senin–Jumat</label>
                    <div class="date-actions">
                        <button class="button" type="button" data-break-period-cancel>Batal</button>
                        <button class="button primary" type="submit">Terapkan</button>
                    </div>
                </div>
            </details>
        </div>
        <label class="recap-field">
            <span class="field-title">Tim</span>
            <span class="recap-select">
                <select class="control" name="team_id"><option value="">Semua tim</option>
                    @foreach($teams as $team)
                        <option value="{{ $team->id }}" @selected($team->id == $f['team_id'])>{{ $team->name }}</option>
                    @endforeach
                </select>
                <svg class="icon" aria-hidden="true"><use href="#break-i-chevron"/></svg>
            </span>
        </label>
        <label class="recap-field">
            <span class="field-title">Petugas</span>
            <span class="recap-select">
                <select class="control" name="user_id"><option value="">Semua petugas</option>
                    @foreach($staff as $person)
                        <option value="{{ $person->id }}" @selected($person->id == $f['user_id'])>{{ $person->name }}</option>
                    @endforeach
                </select>
                <svg class="icon" aria-hidden="true"><use href="#break-i-chevron"/></svg>
            </span>
        </label>
        <label class="recap-field">
            <span class="field-title">Status sesi</span>
            <span class="recap-select">
                <select class="control" name="break_status"><option value="">Semua status</option>
                    @foreach($breakStatuses as $state => $status)
                        <option value="{{ $state }}" @selected($state === $f['break_status'])>{{ $status }}</option>
                    @endforeach
                </select>
                <svg class="icon" aria-hidden="true"><use href="#break-i-chevron"/></svg>
            </span>
        </label>
        <a class="button reset" href="{{ $resetUrl }}"><svg class="icon" aria-hidden="true"><use href="#break-i-reset"/></svg> Reset</a>
    </form>

    <ul class="metrics" aria-label="Ringkasan hasil filter">
        @foreach([
            ['list', 'Total sesi', $breakTotals['count']],
            ['users', 'Petugas tercatat', $breakOfficers],
            ['pause', 'Sedang istirahat', $breakTotals['running']],
            ['clock', 'Durasi sesi selesai', $duration($breakTotals['seconds'])],
        ] as [$icon, $label, $value])
            <li @class(['recap-metric', 'running' => $icon === 'pause'])>
                <span class="metric-icon"><svg class="icon" aria-hidden="true"><use href="#break-i-{{ $icon }}"/></svg></span>
                <span><span class="metric-label">{{ $label }}</span><strong class="metric-value">{{ $value }}</strong></span>
            </li>
        @endforeach
    </ul>

    @include('panel.breaks.sessions')
    @include('panel.breaks.photos')
    @if($corrections->total())
        @include('panel.breaks.corrections')
    @endif
</div>
