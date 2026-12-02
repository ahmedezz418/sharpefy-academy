<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->string('status')->default('present');
            $t->boolean('manual')->default(false);
            $t->timestamp('joined_at')->nullable();
            $t->timestamp('left_at')->nullable();
            $t->timestamps();
            $t->unique(['class_session_id', 'student_id']);
        });
        Schema::create('learning_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->text('topic');
            $t->text('task');
            $t->text('note');
            $t->date('review_date');
            $t->timestamps();
            $t->unique(['class_session_id', 'student_id']);
        });
        Schema::create('meeting_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider', 30);
            $t->string('event_key', 200);
            $t->timestamps();
            $t->unique(['provider', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_events');
        Schema::dropIfExists('learning_logs');
        Schema::dropIfExists('attendances');
    }
};
