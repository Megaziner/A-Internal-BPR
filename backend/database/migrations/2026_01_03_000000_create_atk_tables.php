<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atk_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 100);
            $table->string('unit', 24);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('atk_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained('users');
            $table->uuid('client_key');
            $table->string('fingerprint', 64);
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'client_key']);
            $table->index(['status', 'created_at']);
        });
        Schema::create('atk_request_items', function (Blueprint $table) {
            $table->foreignUlid('request_id')->constrained('atk_requests');
            $table->foreignId('item_id')->constrained('atk_items');
            $table->unsignedInteger('quantity');
            $table->primary(['request_id', 'item_id']);
        });
        Schema::create('atk_movements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('item_id')->constrained('atk_items');
            $table->foreignUlid('request_id')->nullable()->constrained('atk_requests');
            $table->uuid('operation_key')->nullable()->unique();
            $table->integer('delta');
            $table->unsignedInteger('balance');
            $table->text('note')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('created_at');
            $table->unique(['request_id','item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atk_movements');
        Schema::dropIfExists('atk_request_items');
        Schema::dropIfExists('atk_requests');
        Schema::dropIfExists('atk_items');
    }
};
