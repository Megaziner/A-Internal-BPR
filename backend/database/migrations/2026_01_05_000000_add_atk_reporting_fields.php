<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atk_items', function (Blueprint $table) {
            $table->string('category', 80)->nullable();
            $table->unsignedBigInteger('reference_price')->nullable();
        });
        Schema::table('atk_requests', fn(Blueprint $table) => $table->string('unit_name', 100)->nullable());
        Schema::table('atk_movements', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_price')->nullable();
            $table->string('document_no', 80)->nullable();
        });
        Schema::create('atk_budgets', function (Blueprint $table) {
            $table->date('month')->primary();
            $table->unsignedBigInteger('amount');
            $table->string('note', 250)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atk_budgets');
        Schema::table('atk_movements', fn(Blueprint $table) => $table->dropColumn(['unit_price','document_no']));
        Schema::table('atk_requests', fn(Blueprint $table) => $table->dropColumn('unit_name'));
        Schema::table('atk_items', fn(Blueprint $table) => $table->dropColumn(['category','reference_price']));
    }
};
