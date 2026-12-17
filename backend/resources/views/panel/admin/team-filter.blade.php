<form class="controls bpr-admin-top-filter" method="get" action="{{ $workspaceUrl }}">
    <input type="hidden" name="tab" value="{{ $context }}">
    @if($showArchive ?? false)<input type="hidden" name="arsip" value="1">@endif
    <label>Tim<select name="team_id">
        <option value="">Semua tim</option>
        @foreach($teams as $team)<option value="{{ $team->id }}" @selected($f['team_id']==$team->id)>{{ $team->name }}</option>@endforeach
    </select></label>
    <button type="submit">Terapkan filter</button>
</form>
