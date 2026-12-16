<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('requests')->where('operation', 'actual')->delete();

        // Read the queue envelope only. Keep jobs and failed jobs from other features.
        $retiredJob = 'App\\Jobs\\ExportPerformance';
        foreach (['jobs', 'failed_jobs'] as $table) {
            DB::table($table)->select('id', 'payload')->chunkById(200, function ($jobs) use ($table, $retiredJob) {
                $obsolete = $jobs->filter(function ($job) use ($retiredJob) {
                    $envelope = json_decode($job->payload, true);
                    return ($envelope['displayName'] ?? null) === $retiredJob
                        || ($envelope['data']['commandName'] ?? null) === $retiredJob;
                })->pluck('id');

                if ($obsolete->isNotEmpty()) DB::table($table)->whereIn('id', $obsolete)->delete();
            });
        }

        foreach (['actuals', 'targets', 'definitions', 'indicators', 'exports', 'attendance_day_notes'] as $table) {
            Schema::dropIfExists($table);
        }

        if (Schema::hasColumn('sessions_work', 'work_seconds')) {
            Schema::table('sessions_work', fn (Blueprint $table) => $table->dropColumn('work_seconds'));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Data yang dihapus hanya bisa dipulihkan dari cadangan database sebelum migrasi.');
    }
};
