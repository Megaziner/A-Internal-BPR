<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attendance_day_notes', function(Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users');
            $t->foreignId('team_id')->constrained('teams');
            $t->date('work_date');
            $t->string('code',10);
            $t->string('note',250)->nullable();
            $t->foreignId('reviewer_id')->constrained('users');
            $t->dateTime('updated_at');
            $t->unique(['user_id','work_date']);
            $t->index(['team_id','work_date']);
        });
        Schema::table('attachments',fn(Blueprint $t) => $t->json('capture')->nullable());
        Schema::table('events',fn(Blueprint $t) => $t->dateTime('face_verified_at')->nullable());
        Schema::create('attendance_face_profiles',function(Blueprint $t){
            $t->foreignId('user_id')->primary()->constrained('users');
            $t->text('template');
            $t->foreignId('enrolled_by')->constrained('users');
            $t->dateTime('updated_at');
        });
        Schema::create('attendance_face_grants',function(Blueprint $t){
            $t->string('digest',64)->primary();
            $t->foreignId('user_id')->constrained('users');
            $t->date('work_date');
            $t->string('action',16);
            $t->unsignedInteger('version');
            $t->string('image_digest',64);
            $t->dateTime('created_at');
            $t->dateTime('expires_at')->index();
            $t->dateTime('used_at')->nullable();
            $t->index(['user_id','image_digest']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_face_grants');
        Schema::dropIfExists('attendance_face_profiles');
        Schema::table('events',fn(Blueprint $t) => $t->dropColumn('face_verified_at'));
        Schema::table('attachments',fn(Blueprint $t) => $t->dropColumn('capture'));
        Schema::dropIfExists('attendance_day_notes');
    }
};
