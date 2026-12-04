<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->unsignedBigInteger('issued_by')->nullable()->change());
        Schema::create('insight_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->restrictOnDelete();
            $t->json('prompt');
            $t->json('options');
            $t->unsignedTinyInteger('correct');
            $t->timestamps();
        });
        Schema::create('insight_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->json('questions');
            $t->json('answers')->nullable();
            $t->unsignedTinyInteger('score')->nullable();
            $t->dateTime('submitted_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'program_id']);
        });
        Schema::create('programme_purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('program_id')->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_purchases');
        Schema::dropIfExists('insight_attempts');
        Schema::dropIfExists('insight_questions');
    }
};
