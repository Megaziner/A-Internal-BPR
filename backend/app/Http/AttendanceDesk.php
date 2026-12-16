<?php

namespace App\Http;

use App\Domain\{Access, AttendanceMatrix, AttendanceReports};
use App\Support\AttendanceWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AttendanceDesk
{
    public function download(Request $request, AttendanceReports $reports, AttendanceWorkbook $workbook)
    {
        $viewer = $request->user();
        $filter = Input::breakPeriod($request);
        $report = $reports->load($viewer, $filter);
        $team = empty($filter['team_id']) ? 'Semua tim' : (DB::table('teams')
            ->when($viewer->hasRole('kepala') && !$viewer->hasRole('admin'),
                fn ($query) => $query->whereIn('id', Access::teams($viewer)))
            ->where('id', $filter['team_id'])->value('name') ?? 'Tim terpilih');
        $staff = empty($filter['user_id']) ? 'semua petugas' : (Access::scope(DB::table('assignments as a'), $viewer, 'a.')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->where(['a.user_id' => $filter['user_id'], 'a.assignment_role' => 'petugas'])->value('u.name') ?? 'petugas terpilih');
        $status = AttendanceMatrix::STATUSES[$filter['break_status'] ?? ''] ?? 'semua status';
        $label = implode(', ', [$team, $staff, $status]).($filter['weekdays'] ? ', Senin–Jumat' : '');
        $name = 'Rekap-Istirahat-'.$filter['from'].'-'.$filter['to'].'.xlsx';
        $file = $workbook->make($report, $filter, $label);
        try {
            Access::audit($viewer, 'Unduh rekap istirahat', $filter['from'].':'.$filter['to']);
        } catch (\Throwable $error) {
            unlink($file);
            throw $error;
        }

        return response()->streamDownload(function () use ($file) {
            try {
                readfile($file);
            } finally {
                unlink($file);
            }
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store']);
    }
}
