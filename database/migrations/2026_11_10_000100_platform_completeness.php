<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', fn (Blueprint $t) => $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete());
        Schema::create('course_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->string('status')->default('pending');
            $t->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['program_id', 'student_id']);
            $t->index(['program_id', 'status']);
        });
        Schema::create('saved_courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['program_id', 'student_id']);
        });
        Schema::create('course_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->text('question');
            $t->text('answer')->nullable();
            $t->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            // Publication uses independently authored, anonymised FAQ copy, never the private question.
            $t->json('faq')->nullable();
            $t->boolean('published')->default(false);
            $t->timestamps();
            $t->index(['program_id', 'published']);
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key')->unique(); $t->json('value')->nullable(); $t->timestamps();
        });
        Schema::create('home_sections', function (Blueprint $t) {
            $t->id(); $t->string('kind'); $t->json('content'); $t->json('selection');
            $t->unsignedInteger('position')->default(0); $t->boolean('enabled')->default(false);
            $t->timestamp('approved_at')->nullable(); $t->timestamps();
        });
        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id(); $t->string('event'); $t->char('locale', 2);
            $t->string('subject'); $t->text('body'); $t->timestamps(); $t->unique(['event', 'locale']);
        });
        Schema::create('content_pages', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->unsignedInteger('version');
            $t->json('titles'); $t->json('bodies'); $t->string('status')->default('draft');
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('published_at')->nullable(); $t->timestamps(); $t->unique(['slug', 'version']);
            $t->index(['slug', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['content_pages', 'notification_templates', 'home_sections', 'settings', 'course_questions', 'saved_courses', 'course_reviews'] as $table) Schema::dropIfExists($table);
        Schema::table('programs', fn (Blueprint $t) => $t->dropConstrainedForeignId('created_by'));
    }
};
