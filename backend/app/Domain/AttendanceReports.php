<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AttendanceReports
{
    public function load(User $viewer, array $filter): array
    {
        $days = AttendanceMatrix::days($filter['from'], $filter['to'], $filter['weekdays'] ?? true);
        $segments = $this->segments($viewer, $filter, $days)
            ->orderBy('s.work_date')->orderBy('u.name')->orderBy('b.started_at')->orderBy('b.id')->get();
        $status = $filter['break_status'] ?? null;
        $roster = Access::scope(DB::table('assignments as a'), $viewer, 'a.')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->join('teams as t', 't.id', '=', 'a.team_id')
            ->where('a.assignment_role', 'petugas')
            ->where('a.starts_on', '<=', $filter['to'])
            ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $filter['from']));
        foreach (['team_id', 'user_id'] as $field) {
            if (!empty($filter[$field])) $roster->where('a.'.$field, $filter[$field]);
        }
        $people = $status === null
            ? $roster->get(['a.user_id', 'a.team_id', 'a.starts_on', 'a.ends_on', 'u.name', 't.name as team_name'])
            : [];

        return AttendanceMatrix::assemble($days, $people, $segments, $status, Access::today());
    }

    public function recap(User $viewer, array $filter): array
    {
        $segments = $this->filteredSegments($viewer, $filter);
        return [
            'officers' => (clone $segments)->distinct()->count('s.user_id'),
            'dates' => (clone $segments)->select('s.work_date')->distinct()->pluck('s.work_date')->all(),
            'rows' => $segments->orderByDesc('s.work_date')->orderBy('b.started_at')->orderBy('b.id')
                ->paginate(25, ['*'], 'breaks_page'),
        ];
    }

    public function detail(User $viewer, array $filter, string $session): ?object
    {
        return $this->filteredSegments($viewer, $filter)->where('b.id', $session)->first();
    }

    private function filteredSegments(User $viewer, array $filter): Builder
    {
        $days = AttendanceMatrix::days($filter['from'], $filter['to'], $filter['weekdays'] ?? true);
        $query = $this->segments($viewer, $filter, $days);
        $today = Access::today();

        return match ($filter['break_status'] ?? null) {
            'active' => $query->whereNull('b.ended_at')->where('s.work_date', $today),
            'unfinished' => $query->whereNull('b.ended_at')->where('s.work_date', '<>', $today),
            'complete' => $query->whereNotNull('b.ended_at'),
            default => $query,
        };
    }

    private function segments(User $viewer, array $filter, array $days): Builder
    {
        abort_unless(Access::canViewOperations($viewer), 403);
        return Access::forPeriod(Access::scope(DB::table('sessions_work as s'), $viewer, 's.'), $filter, 's.')
            ->whereIn('s.work_date', $days)
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->join('teams as t', 't.id', '=', 's.team_id')
            ->join('attendance_breaks as b', 'b.session_id', '=', 's.id')
            ->leftJoin('break_evidence as start_proof', 'start_proof.event_id', '=', 'b.id')
            ->leftJoin('break_evidence as end_proof', 'end_proof.event_id', '=', 'b.end_event_id')
            ->select('b.id', 's.user_id', 's.team_id', 's.work_date', 'u.name', 't.name as team_name',
                'b.started_at', 'b.ended_at', 'start_proof.event_id as start_photo', 'end_proof.event_id as end_photo');
    }
}
