@if($teams->isEmpty())
    <section class="box"><p>Belum ada tim yang bisa dipilih.</p></section>
@else
    <form class="box kpi-filters" method="get" action="{{ $workspaceUrl }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label>Tim
            <select name="team_id" required>
                @foreach($teams as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $team?->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Bulan
            <input type="month" name="month" value="{{ $kpiMonth }}" required>
        </label>
        <button type="submit" class="btn">Tampilkan</button>
        @if($admin && $team)
            <a class="btn secondary" href="{{ $workspaceUrl.'?'.http_build_query([
                'tab' => $tab === 'kpi' ? 'pengaturan-kpi' : 'kpi', 'team_id' => $team->id, 'month' => $kpiMonth,
            ]) }}">{{ $tab === 'kpi' ? 'Atur KPI' : 'Lihat pencapaian' }}</a>
        @endif
    </form>
@endif
