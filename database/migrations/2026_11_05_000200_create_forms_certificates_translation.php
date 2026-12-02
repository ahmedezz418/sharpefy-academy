<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_definitions', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('kind')->default('custom');
            $t->json('titles');
            $t->json('fields');
            $t->string('status')->default('draft');
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
        });
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_definition_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->json('answers');
            $t->json('schema_snapshot');
            $t->unsignedInteger('revision');
            $t->string('status')->default('new');
            $t->text('staff_notes')->nullable();
            $t->foreignId('recommended_program_id')->nullable()->constrained('programs')->nullOnDelete();
            $t->timestamp('assessment_at')->nullable();
            $t->string('assessment_timezone')->nullable();
            $t->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['form_definition_id', 'status']);
        });
        Schema::table('consent_records', function (Blueprint $t) {
            $t->foreign('form_submission_id')->references('id')->on('form_submissions')->nullOnDelete();
        });
        Schema::create('certificates', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->foreignId('student_id')->constrained('users');
            $t->foreignId('program_id')->constrained();
            $t->foreignId('issued_by')->constrained('users');
            $t->string('kind');
            $t->text('details')->nullable();
            $t->timestamp('issued_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('translation_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_definition_id')->constrained();
            $t->unsignedInteger('revision');
            $t->string('path');
            $t->string('source_locale', 2);
            $t->string('target_locale', 2);
            $t->text('source_text');
            $t->text('draft_text')->nullable();
            $t->string('status')->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('consent_records', fn (Blueprint $t) => $t->dropForeign(['form_submission_id']));
        foreach (['translation_drafts', 'certificates', 'form_submissions', 'form_definitions'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
