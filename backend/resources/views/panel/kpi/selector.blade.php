@if($teams->isEmpty())
    <section class="box"><p>Belum ada tim yang bisa dipilih.</p></section>
@else
    <form class="box kpi-filters kpi-board-filters" method="get" action="{{ $workspaceUrl }}" data-kpi-period>
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label>Tim
            <select name="team_id" required>
                @foreach($teams as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $team?->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        @if($tab === 'kpi')
            <fieldset class="kpi-period-switch">
                <legend>Tampilan</legend>
                <div>
                    <label><input type="radio" name="period_view" value="month" data-kpi-period-view @checked(!$annualView)><span>Bulanan</span></label>
                    <label><input type="radio" name="period_view" value="year" data-kpi-period-view @checked($annualView)><span>Tahunan</span></label>
                </div>
            </fieldset>
            <label data-kpi-period-year>Tahun<input type="number" name="year" min="1900" max="9999" value="{{ $year }}"></label>
        @endif
        <label data-kpi-period-month>Bulan<input type="month" name="month" value="{{ $kpiMonth }}"></label>
        @if($tab === 'kpi' && $team)
            <label>Petugas
                <select name="person">
                    <option value="">Semua petugas</option>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}" @selected((int) $member->id === $person)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button type="submit" class="btn">Tampilkan</button>
        @if($admin && $team)
            <a class="btn secondary" href="{{ $workspaceUrl.'?'.http_build_query([
                'tab' => $tab === 'kpi' ? 'pengaturan-kpi' : 'kpi',
                'team_id' => $team->id, 'month' => $annualView && (int) $kpiMonth !== $year ? $year.'-01' : $kpiMonth,
            ]) }}">{{ $tab === 'kpi' ? 'Atur KPI' : 'Lihat pencapaian' }}</a>
        @endif
    </form>
@endif
