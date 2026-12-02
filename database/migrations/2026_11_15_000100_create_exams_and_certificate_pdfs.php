<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cohort_id')->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('title');
            $t->text('instructions')->nullable();
            $t->string('status')->default('draft')->index();
            $t->json('questions');
            $t->timestamp('opened_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('score');
            $t->unsignedInteger('max_score');
            $t->json('review');
            $t->timestamp('submitted_at');
            $t->unique(['exam_id', 'student_id']);
        });
        Schema::table('certificates', function (Blueprint $t) {
            $t->string('student_display_name')->nullable();
            $t->string('program_display_name')->nullable();
            $t->string('pdf_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn(['student_display_name', 'program_display_name', 'pdf_path']));
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exams');
    }
};
