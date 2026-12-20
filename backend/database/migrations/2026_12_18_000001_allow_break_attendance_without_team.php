<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sessions_work', 'corrections'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->foreignId('team_id')->nullable()->change());
        }
    }

    public function down(): void
    {
        foreach (['sessions_work', 'corrections'] as $table) {
            if (DB::table($table)->whereNull('team_id')->exists()) {
                throw new RuntimeException('Data istirahat Lintas Tim sudah tercatat. Pulihkan cadangan untuk mengembalikan skema lama.');
            }
        }
        foreach (['sessions_work', 'corrections'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->foreignId('team_id')->change());
        }
    }
};
