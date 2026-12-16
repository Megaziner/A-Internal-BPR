<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams');
            $table->date('month');
            $table->boolean('enabled')->default(true);
            $table->unique(['team_id', 'month']);
        });

        Schema::create('kpi_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods');
            $table->foreignUlid('activity_type_id')->constrained('activity_types');
            $table->string('label', 80);
            $table->string('unit', 24);
            $table->string('method', 20);
            $table->string('number_key', 40)->nullable();
            $table->string('choice_key', 40)->nullable();
            $table->string('choice_value', 100)->nullable();
            $table->boolean('enabled')->default(true);
            $table->unique(['period_id', 'label']);
        });

        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->foreignId('metric_id')->constrained('kpi_metrics');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('amount', 17, 2);
            $table->primary(['metric_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_targets');
        Schema::dropIfExists('kpi_metrics');
        Schema::dropIfExists('kpi_periods');
    }
};
