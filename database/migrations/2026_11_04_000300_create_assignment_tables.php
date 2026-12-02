<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->string('title');
            $t->text('instructions');
            $t->timestamp('due_at')->nullable();
            $t->timestamps();
            $t->index(['cohort_id', 'student_id']);
        });
        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->text('body')->nullable();
            $t->string('path')->nullable();
            $t->string('name')->nullable();
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('bytes')->nullable();
            $t->string('status')->default('submitted');
            $t->text('feedback')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->unique(['assignment_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('assignments');
    }
};
