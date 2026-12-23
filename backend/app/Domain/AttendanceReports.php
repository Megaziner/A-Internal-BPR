<?php

namespace App\Domain;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AttendanceReports
{
    public function load(User $viewer, array $filter): array
    {
        $today = Access::today();
        $days = AttendanceMatrix::days($filter['from'], $filter['to'], $filter['weekdays'] ?? false);
        $segments = $this->segments($viewer, $filter, $days)
            ->orderByDesc('s.work_date')->orderBy('u.name')->orderBy('t.name')
            ->orderBy('s.user_id')->orderBy('s.team_id')->orderBy('b.started_at')->orderBy('b.id')->cursor();
        $groups = $numbers = $breaks = $officers = [];
        $totals = ['count' => 0, 'finished' => 0, 'running' => 0, 'seconds' => 0];

        foreach ($segments as $segment) {
            $key = $segment->work_date.':'.$segment->user_id.':'.$segment->team_id;
            $number = $numbers[$key] = ($numbers[$key] ?? 0) + 1;
            $state = AttendanceMatrix::status($segment->work_date, $segment->ended_at, $today);
            if (isset($filter['break_status']) && $state !== $filter['break_status']) {
                continue;
            }
            $identity = ['date' => $segment->work_date, 'name' => $segment->name, 'team' => $segment->team_name ?? 'Lintas Tim'];
            $seconds = AttendanceMatrix::seconds($segment->started_at, $segment->ended_at);
            $session = $identity + [
                'id' => $segment->id, 'number' => $number, 'state' => $state, 'status' => AttendanceMatrix::STATUSES[$state],
                'start' => AttendanceMatrix::time($segment->started_at), 'end' => AttendanceMatrix::time($segment->ended_at),
                'seconds' => $seconds, 'start_photo' => $segment->start_photo, 'end_photo' => $segment->end_photo,
                'photo_metadata' => [],
            ];
            foreach (['start', 'end'] as $side) {
                if ($session[$side.'_photo'] === null) {
                    continue;
                }
                $session['photo_metadata'][$side] = [
                    'submitted' => $segment->{$side.'_recorded_at'},
                    'capture' => [
                        'source' => 'camera',
                        'captured_at' => $segment->{$side.'_captured_at'},
                        'lat' => $segment->{$side.'_latitude'},
                        'lon' => $segment->{$side.'_longitude'},
                        'accuracy' => $segment->{$side.'_accuracy'},
                    ],
                ];
            }
            $groups[$key] ??= $identity + ['sessions' => [], 'finished' => 0, 'running' => 0, 'seconds' => 0];
            $groups[$key]['sessions'][] = $session;
            $groups[$key]['finished'] += (int) ($state === 'complete');
            $groups[$key]['running'] += (int) ($state === 'active');
            $groups[$key]['seconds'] += $seconds ?? 0;
            $breaks[$segment->id] = $session;
            $officers[$segment->user_id] = true;
            $totals['count']++;
            $totals['finished'] += (int) ($state === 'complete');
            $totals['running'] += (int) ($state === 'active');
            $totals['seconds'] += $seconds ?? 0;
        }

        return ['days' => $days, 'groups' => $groups, 'breaks' => $breaks, 'totals' => $totals, 'officers' => count($officers)];
    }

    private function segments(User $viewer, array $filter, array $days): Builder
    {
        abort_unless(Access::canViewOperations($viewer), 403);

        return Access::forPeriod(Access::scope(DB::table('sessions_work as s'), $viewer, 's.'), $filter, 's.')
            ->whereIn('s.work_date', $days)
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('teams as t', 't.id', '=', 's.team_id')
            ->join('attendance_breaks as b', 'b.session_id', '=', 's.id')
            ->leftJoin('break_evidence as start_proof', 'start_proof.event_id', '=', 'b.id')
            ->leftJoin('break_evidence as end_proof', 'end_proof.event_id', '=', 'b.end_event_id')
            ->leftJoin('events as start_event', 'start_event.id', '=', 'start_proof.event_id')
            ->leftJoin('events as end_event', 'end_event.id', '=', 'end_proof.event_id')
            ->select('b.id', 's.user_id', 's.team_id', 's.work_date', 'u.name', 't.name as team_name',
                'b.started_at', 'b.ended_at', 'start_proof.event_id as start_photo', 'end_proof.event_id as end_photo',
                'start_event.recorded_at as start_recorded_at', 'end_event.recorded_at as end_recorded_at',
                'start_proof.captured_at as start_captured_at', 'end_proof.captured_at as end_captured_at',
                'start_proof.latitude as start_latitude', 'end_proof.latitude as end_latitude',
                'start_proof.longitude as start_longitude', 'end_proof.longitude as end_longitude',
                'start_proof.accuracy as start_accuracy', 'end_proof.accuracy as end_accuracy');
    }

    public function people(User $viewer, array $filter): Builder
    {
        $assigned = DB::table('assignments as a')
            ->where('a.assignment_role', 'petugas')
            ->when($viewer->hasRole('kepala') && !$viewer->hasRole('admin'),
                fn ($query) => $query->whereIn('a.team_id', Access::teams($viewer)))
            ->when($filter['team_id'], fn ($query) => $query->where('a.team_id', $filter['team_id']))
            ->where('a.starts_on', '<=', $filter['to'])
            ->where(fn ($query) => $query->whereNull('a.ends_on')->orWhere('a.ends_on', '>=', $filter['from']))
            ->select('a.user_id');

        $recorded = fn (string $table) => Access::forPeriod(
            Access::scope(DB::table($table), $viewer), array_diff_key($filter, ['user_id' => true])
        )->select('user_id');

        return DB::table('users')->where(function (Builder $query) use ($assigned, $recorded) {
            $query->whereIn('id', $assigned)
                ->orWhereIn('id', $recorded('sessions_work'))
                ->orWhereIn('id', $recorded('corrections'));
        });
    }
}
