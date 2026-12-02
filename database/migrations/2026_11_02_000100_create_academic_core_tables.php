<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name'); // {ar, en, fr}
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique(); // handbook code, e.g. QR08
            $table->string('slug')->unique();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->string('level', 32)->nullable();
            $table->string('age_range', 16)->nullable();
            $table->unsignedSmallInteger('sessions_count')->default(0);
            $table->unsignedSmallInteger('minutes_per_session')->default(0);
            $table->unsignedSmallInteger('weeks')->default(0);
            // Masterplan §13.5. Payment is impossible in draft.
            $table->string('state', 24)->default('draft')->index();
            $table->boolean('waitlist_only')->default(false);
            $table->json('prerequisites')->nullable(); // program codes
            $table->json('content')->nullable();       // student-facing units, lessons, assessments
            $table->json('staff_notes')->nullable();   // teacher-only: keys, rubrics, plans. Never sent to students.
            $table->timestamps();
            $table->index(['department_id', 'state']);
        });

        // Prices are a client decision (masterplan §10 are test proposals): nothing is seeded here.
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->unsignedInteger('price_cents')->nullable();
            $table->char('currency', 3)->default('EUR');
            $table->unsignedTinyInteger('sessions_per_month')->default(4);
            $table->unsignedTinyInteger('group_size')->default(6);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('capacity')->default(6);
            $table->string('timezone', 64)->default('Europe/Paris');
            $table->json('weekdays');            // ISO weekdays, 1 = Monday ... 7 = Sunday
            $table->time('start_time');          // wall-clock time in the cohort timezone
            $table->date('start_date');
            $table->string('status', 16)->default('planned')->index(); // planned, started, completed, cancelled
            $table->timestamps();
            $table->index(['program_id', 'status']);
            $table->index('teacher_id');
        });

        // "sessions" is Laravel's own table, so the occurrences live in class_sessions.
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->dateTime('starts_at')->index(); // UTC
            $table->dateTime('ends_at');            // UTC
            $table->string('status', 16)->default('scheduled'); // scheduled, live, done, cancelled
            $table->string('meeting_provider', 16)->nullable();
            $table->string('meeting_id')->nullable();
            $table->text('join_url')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
            $table->unique(['cohort_id', 'number']);
            $table->index(['cohort_id', 'starts_at']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            // pending (awaiting payment), active, waitlisted, paused, completed, cancelled
            $table->string('status', 16)->default('pending')->index();
            $table->timestamps();
            $table->unique(['cohort_id', 'student_id']); // a reload can never enrol twice
            $table->index(['student_id', 'status']);
        });

        Schema::create('waitlist_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['program_id', 'user_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['waitlist_requests', 'enrollments', 'class_sessions', 'cohorts', 'plans', 'programs', 'departments'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
