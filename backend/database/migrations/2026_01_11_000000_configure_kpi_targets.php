<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_metrics', function (Blueprint $table) {
            $table->unsignedTinyInteger('summary_order')->nullable();
        });
        Schema::create('kpi_recurring_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams');
            $table->ulid('metric_key');
            $table->foreignId('user_id')->constrained('users');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('amount', 17, 2);
            $table->unique(['team_id', 'metric_key', 'user_id', 'starts_on'], 'kpi_recurring_identity');
        });
        Schema::create('kpi_annual_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams');
            $table->ulid('metric_key');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedSmallInteger('year');
            $table->decimal('amount', 17, 2);
            $table->string('allocation_mode', 10);
            $table->text('allocation')->nullable();
            $table->unique(['team_id', 'metric_key', 'user_id', 'year'], 'kpi_annual_identity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_annual_targets');
        Schema::dropIfExists('kpi_recurring_targets');
        Schema::table('kpi_metrics', fn (Blueprint $table) => $table->dropColumn('summary_order'));
    }
};
