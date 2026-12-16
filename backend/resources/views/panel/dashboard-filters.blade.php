<form class="surface filters" method="get" action="{{ $workspaceUrl }}" aria-label="Filter {{ $tabs[$tab] }}">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="filters-head">
        <div class="filter-caption"><span class="ico glyph-list-filter" style="--i:17px" aria-hidden="true"></span>Filter data</div>
        <span class="caption">Periode tampil · {{ $f['from'] }} @if($f['from']!==$f['to']) – {{ $f['to'] }} @endif WITA</span>
    </div>
    <div @class(['filters-grid','add-field'=>$tab==='istirahat'])>
        <div class="field"><label for="bpr-from">Dari</label><input type="date" id="bpr-from" name="from" required value="{{ $f['from'] }}"></div>
        <div class="field"><label for="bpr-to">Sampai</label><input type="date" id="bpr-to" name="to" required value="{{ $f['to'] }}"></div>
        <div class="field"><label for="bpr-team">Tim</label><span class="select-wrap">
            <select name="team_id" id="bpr-team"><option value="">Semua tim</option>
                @foreach($teams as $t)<option value="{{ $t->id }}" @selected($f['team_id']==$t->id)>{{ $t->name }}</option>@endforeach
            </select><span class="ico glyph-chevron-down" style="--i:14px" aria-hidden="true"></span>
        </span></div>
        <div class="field"><label for="bpr-user">Petugas</label><span class="select-wrap">
            <select name="user_id" id="bpr-user"><option value="">Semua petugas</option>
                @foreach($staff as $s)<option value="{{ $s->id }}" @selected($f['user_id']==$s->id)>{{ $s->name }}</option>@endforeach
            </select><span class="ico glyph-chevron-down" style="--i:14px" aria-hidden="true"></span>
        </span></div>
        @if($tab==='istirahat')
            <div class="field"><label for="bpr-break-status">Status istirahat</label><span class="select-wrap">
                <select name="break_status" id="bpr-break-status"><option value="">Semua status</option>
                    @foreach($breakStatuses as $key => $label)<option value="{{ $key }}" @selected($key === $f['break_status'])>{{ $label }}</option>@endforeach
                </select><span class="ico glyph-chevron-down" style="--i:14px" aria-hidden="true"></span>
            </span></div>
        @endif
        <div class="filter-actions"><a class="btn text" href="{{ $workspaceUrl.'?'.http_build_query(['tab'=>$tab]) }}">Reset</a><button class="btn" type="submit">Terapkan</button></div>
    </div>
    @if($tab === 'istirahat')
        <div class="bpr-break-options">
            <input type="hidden" name="weekdays" value="0">
            <label class="weekdays"><input type="checkbox" name="weekdays" value="1" @checked($f['weekdays'])>Senin–Jumat</label>
        </div>
    @endif
</form>
