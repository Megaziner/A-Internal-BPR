<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('teams', function(Blueprint $t){
            $t->id();
            $t->string('name')->unique();
        });
        Schema::create('users', function(Blueprint $t){
            $t->id();
            $t->string('username')->unique();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('assignments', function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->string('assignment_role');
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->unique(['user_id','team_id','starts_on']);
        });
        Schema::create('sessions_work', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->date('work_date');
            $t->unsignedInteger('version')->default(0);
            $t->string('state')->default('Belum masuk');
            $t->ulid('active_break_id')->nullable();
            $t->unsignedInteger('break_seconds')->default(0);
            $t->unsignedInteger('work_seconds')->nullable();
            $t->unique(['user_id','work_date']);
            $t->index(['team_id','work_date']);
        });
        Schema::create('events', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('session_id')->constrained('sessions_work');
            $t->unsignedInteger('sequence');
            $t->unique(['session_id','sequence']);
            $t->string('action');
            $t->dateTime('recorded_at');
            $t->dateTime('original_at');
            $t->dateTime('effective_at');
            $t->index(['session_id','effective_at']);
        });
        Schema::create('attendance_breaks', function(Blueprint $t){
            $t->foreignUlid('id')->primary()->constrained('events');
            $t->foreignUlid('session_id')->constrained('sessions_work');
            $t->foreignUlid('end_event_id')->nullable()->unique()->constrained('events');
            $t->dateTime('started_at');
            $t->dateTime('ended_at')->nullable();
        });
        Schema::create('corrections', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->date('work_date');
            $t->foreignUlid('event_id')->nullable()->constrained('events');
            $t->string('action');
            $t->dateTime('previous_at')->nullable();
            $t->dateTime('proposed_at');
            $t->text('reason');
            $t->string('status');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->text('note')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('activity_types', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('team_id')->constrained('teams');
            $t->string('label');
            $t->unique(['team_id','label']);
        });
        Schema::create('forms', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('type_id')->constrained('activity_types');
            $t->unsignedInteger('version');
            $t->string('state');
            $t->json('fields');
            $t->foreignId('author_id')->nullable()->constrained('users');
            $t->dateTime('published_at')->nullable();
            $t->unique(['type_id','version']);
        });
        Schema::create('reports', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->foreignUlid('type_id')->constrained('activity_types');
            $t->date('work_date');
            $t->uuid('client_draft_id');
            $t->unsignedInteger('version');
            $t->string('status');
            $t->unique(['user_id','client_draft_id']);
            $t->index(['team_id','work_date','status']);
        });
        Schema::create('revisions', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('report_id')->constrained('reports');
            $t->foreignUlid('form_id')->constrained('forms');
            $t->unsignedInteger('version');
            $t->json('payload');
            $t->dateTime('submitted_at');
            $t->unique(['report_id','version']);
        });
        Schema::create('attachments', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('revision_id')->constrained('revisions');
            $t->string('path');
            $t->string('mime');
            $t->unsignedInteger('size');
            $t->string('checksum');
            $t->unique('revision_id');
            $t->unique('path');
        });
        Schema::create('reviews', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('revision_id')->constrained('revisions');
            $t->foreignId('reviewer_id')->constrained('users');
            $t->string('decision');
            $t->text('note')->nullable();
            $t->dateTime('reviewed_at');
            $t->unique('revision_id');
        });
        Schema::create('indicators', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('team_id')->constrained('teams');
            $t->string('label');
            $t->unique(['team_id','label']);
        });
        Schema::create('definitions', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignUlid('indicator_id')->constrained('indicators');
            $t->date('effective_from');
            $t->string('unit');
            $t->string('source');
            $t->string('aggregation');
            $t->foreignUlid('type_id')->nullable()->constrained('activity_types');
            $t->string('field_key')->nullable();
            $t->string('equals_value')->nullable();
            $t->unique(['indicator_id','effective_from']);
        });
        Schema::create('targets', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->foreignUlid('indicator_id')->constrained('indicators');
            $t->foreignUlid('definition_id')->constrained('definitions');
            $t->date('work_date');
            $t->decimal('amount', 18, 2);
            $t->unique(['user_id','indicator_id','work_date']);
        });
        Schema::create('actuals', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->foreignUlid('indicator_id')->constrained('indicators');
            $t->foreignUlid('definition_id')->constrained('definitions');
            $t->date('work_date');
            $t->decimal('amount', 18, 2);
            $t->unsignedInteger('version');
            $t->string('status');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->dateTime('reviewed_at')->nullable();
            $t->dateTime('submitted_at');
            $t->unique(['user_id','indicator_id','work_date','version']);
        });
        Schema::create('requests', function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->string('operation');
            $t->uuid('client_key');
            $t->string('fingerprint');
            $t->json('result');
            $t->unique(['user_id','operation','client_key']);
        });
        Schema::create('exports', function(Blueprint $t){
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->json('filters');
            $t->string('scope_hash');
            $t->string('status');
            $t->string('path')->nullable();
            $t->dateTime('expires_at');
            $t->dateTime('created_at');
        });
        Schema::create('jobs', function(Blueprint $t){
            $t->bigIncrements('id');
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function(Blueprint $t){
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }
    public function down(): void {
        foreach (['failed_jobs','jobs','exports','requests','actuals','targets','definitions','indicators','reviews','attachments','revisions','reports','forms','activity_types','corrections','attendance_breaks','events','sessions_work','assignments','users','teams'] as $table) Schema::dropIfExists($table);
    }
};
