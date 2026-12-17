<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_metrics', function (Blueprint $table) {
            $table->ulid('activity_type_id')->nullable()->change();
        });
        Schema::create('kpi_source_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('user_id')->constrained('users');
            $table->string('kind', 16);
            $table->date('work_date');
            $table->char('reference_hash', 64);
            $table->string('reference', 100)->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->unique(['team_id', 'kind', 'reference_hash']);
            $table->index(['team_id', 'kind', 'work_date', 'user_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('kpi_source_rows')->exists() || DB::table('kpi_metrics')->whereNull('activity_type_id')->exists()) {
            throw new RuntimeException('Pulihkan cadangan pra-patch untuk mengembalikan skema setelah impor atau paket KPI baru digunakan.');
        }
        Schema::dropIfExists('kpi_source_rows');
        Schema::table('kpi_metrics', function (Blueprint $table) {
            $table->ulid('activity_type_id')->nullable(false)->change();
        });
    }
};
