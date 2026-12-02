<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('academic_skills', function (Blueprint $t) {
            $t->id(); $t->foreignId('program_id')->constrained()->restrictOnDelete();
            $t->string('name', 200); $t->text('description')->nullable(); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('skill_observations', function (Blueprint $t) {
            $t->id(); $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->foreignId('academic_skill_id')->constrained()->restrictOnDelete();
            $t->foreignId('assessed_by')->constrained('users')->restrictOnDelete();
            $t->string('phase', 20); $t->unsignedTinyInteger('level'); $t->text('evidence');
            $t->date('observed_on'); $t->timestamps(); $t->index(['enrollment_id', 'observed_on']);
        });
        Schema::create('learning_plans', function (Blueprint $t) {
            $t->id(); $t->foreignId('enrollment_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $t->string('starting_level', 200); $t->text('baseline'); $t->text('goal'); $t->text('homework');
            $t->date('review_on'); $t->timestamps();
        });
        Schema::create('academic_reports', function (Blueprint $t) {
            $t->id(); $t->foreignId('enrollment_id')->constrained()->restrictOnDelete(); $t->date('month');
            $t->text('achievement'); $t->text('priority'); $t->text('next_task'); $t->date('review_on');
            $t->json('snapshot'); $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at')->nullable(); $t->timestamps(); $t->unique(['enrollment_id', 'month']);
        });
        Schema::create('academic_interventions', function (Blueprint $t) {
            $t->id(); $t->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $t->string('trigger', 30); $t->string('status', 20)->default('suggested'); $t->text('reason');
            $t->text('goal')->nullable(); $t->text('action')->nullable(); $t->date('review_on')->nullable();
            $t->text('outcome')->nullable(); $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps(); $t->index(['enrollment_id', 'status']);
        });
        Schema::create('question_bank_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('cohort_id')->constrained()->restrictOnDelete();
            $t->foreignId('academic_skill_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('difficulty', 15); $t->json('question'); $t->timestamps();
        });
        Schema::table('exams', function (Blueprint $t) {
            $t->unsignedSmallInteger('duration_minutes')->nullable(); $t->unsignedTinyInteger('pass_percent')->default(60);
            $t->unsignedSmallInteger('draw_count')->nullable(); $t->boolean('shuffle_options')->default(false);
        });
        Schema::table('exam_attempts', function (Blueprint $t) {
            $t->index(['exam_id', 'student_id'], 'exam_student_lookup');
            $t->dropUnique(['exam_id', 'student_id']);
            $t->unsignedSmallInteger('attempt_number')->default(1); $t->boolean('passed')->nullable();
            $t->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_student_attempt_unique');
        });
        Schema::create('exam_sittings', function (Blueprint $t) {
            $t->id(); $t->foreignId('exam_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->unsignedSmallInteger('attempt_number'); $t->json('questions'); $t->json('answers'); $t->unsignedInteger('answers_revision')->default(0);
            $t->timestamp('started_at'); $t->timestamp('expires_at')->nullable();
            $t->foreignId('exam_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $t->timestamps(); $t->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_sitting_attempt_unique');
        });
        Schema::create('exam_retake_grants', function (Blueprint $t) {
            $t->id(); $t->foreignId('exam_id')->constrained()->restrictOnDelete(); $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->unsignedSmallInteger('allowed_attempts')->default(1); $t->text('reason');
            $t->foreignId('granted_by')->constrained('users')->restrictOnDelete(); $t->timestamps(); $t->unique(['exam_id', 'student_id']);
        });
        Schema::table('lessons', fn (Blueprint $t) => $t->foreignId('exam_id')->nullable()->constrained()->restrictOnDelete());
        Schema::create('lesson_gates', function (Blueprint $t) {
            $t->id(); $t->foreignId('lesson_id')->unique()->constrained()->cascadeOnDelete(); $t->json('requirements'); $t->timestamps();
        });
        Schema::create('lesson_gate_overrides', function (Blueprint $t) {
            $t->id(); $t->foreignId('lesson_id')->constrained()->cascadeOnDelete(); $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('granted_by')->constrained('users')->restrictOnDelete(); $t->text('reason'); $t->timestamps(); $t->unique(['lesson_id', 'student_id']);
        });
        Schema::create('teacher_availabilities', function (Blueprint $t) {
            $t->id(); $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete(); $t->unsignedTinyInteger('weekday');
            $t->string('timezone', 80); $t->time('starts_at'); $t->time('ends_at'); $t->timestamps();
        });
        Schema::table('class_sessions', function (Blueprint $t) {
            $t->foreignId('substitute_teacher_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('actual_started_at')->nullable(); $t->timestamp('actual_ended_at')->nullable();
            $t->text('staffing_reason')->nullable();
        });
        Schema::create('makeup_requests', function (Blueprint $t) {
            $t->id(); $t->foreignId('class_session_id')->constrained()->restrictOnDelete(); $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete(); $t->text('reason'); $t->string('status', 20)->default('pending');
            $t->foreignId('replacement_session_id')->nullable()->constrained('class_sessions')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete(); $t->text('decision')->nullable(); $t->timestamps();
            $t->unique(['class_session_id', 'student_id']);
        });
        Schema::create('teaching_observations', function (Blueprint $t) {
            $t->id(); $t->foreignId('class_session_id')->constrained()->restrictOnDelete(); $t->foreignId('observer_id')->constrained('users')->restrictOnDelete();
            $t->json('ratings'); $t->text('evidence'); $t->text('action'); $t->date('review_on'); $t->timestamps();
        });
        Schema::create('teacher_rates', function (Blueprint $t) {
            $t->id(); $t->foreignId('teacher_id')->unique()->constrained('users')->restrictOnDelete(); $t->unsignedInteger('hourly_cents');
            $t->foreignId('approved_by')->constrained('users')->restrictOnDelete(); $t->timestamps();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('exam_attempts')->where('attempt_number','>',1)->exists()) throw new \RuntimeException('Retake history exists; retain schema and restore code instead.');
        foreach (['teacher_rates','teaching_observations','makeup_requests'] as $table) Schema::dropIfExists($table);
        Schema::table('class_sessions', function (Blueprint $t) { $t->dropConstrainedForeignId('substitute_teacher_id'); $t->dropColumn(['actual_started_at','actual_ended_at','staffing_reason']); });
        foreach (['teacher_availabilities','lesson_gate_overrides','lesson_gates'] as $table) Schema::dropIfExists($table);
        Schema::table('lessons', fn (Blueprint $t) => $t->dropConstrainedForeignId('exam_id'));
        Schema::dropIfExists('exam_retake_grants'); Schema::dropIfExists('exam_sittings');
        // Rollback of populated retakes requires an operator decision; never discard attempt history.
        Schema::table('exam_attempts', function (Blueprint $t) { $t->dropUnique('exam_student_attempt_unique'); $t->dropColumn(['attempt_number','passed']); $t->unique(['exam_id','student_id']); $t->dropIndex('exam_student_lookup'); });
        Schema::table('exams', fn (Blueprint $t) => $t->dropColumn(['duration_minutes','pass_percent','draw_count','shuffle_options']));
        foreach (['question_bank_items','academic_interventions','academic_reports','learning_plans','skill_observations','academic_skills'] as $table) Schema::dropIfExists($table);
    }
};
