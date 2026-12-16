<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('break_evidence', function (Blueprint $table) {
            $table->foreignUlid('event_id')->constrained('events')->cascadeOnDelete();
            $table->primary('event_id');
            $table->foreignId('user_id')->constrained('users');
            $table->char('sha256', 64);
            $table->longText('jpeg_base64');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->decimal('accuracy', 6, 2);
            $table->dateTime('captured_at');
            $table->dateTime('fix_at');
            $table->unique(['user_id', 'sha256']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('break_evidence');
    }
};
