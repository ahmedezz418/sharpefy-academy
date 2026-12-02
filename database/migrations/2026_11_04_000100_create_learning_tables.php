<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->string('unit')->nullable();
            $t->unsignedInteger('position')->default(0);
            $t->json('title');
            $t->string('kind');
            $t->text('body')->nullable();
            $t->string('video_url', 2048)->nullable();
            $t->string('status')->default('draft');
            $t->timestamps();
            $t->index(['program_id', 'status', 'position']);
        });
        Schema::create('lesson_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('name');
            $t->string('mime');
            $t->unsignedBigInteger('bytes');
            $t->timestamps();
        });
        Schema::create('lesson_progress', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('lesson_key');
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['program_id', 'student_id', 'lesson_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('lesson_files');
        Schema::dropIfExists('lessons');
    }
};
