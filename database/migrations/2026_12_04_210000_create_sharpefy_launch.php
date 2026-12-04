<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('department_id')->constrained()->restrictOnDelete();
            $t->string('code', 4);
            $t->json('name');
            $t->timestamps();
            $t->unique(['department_id', 'code']);
        });
        Schema::table('programs', function (Blueprint $t) {
            $t->foreignId('specialty_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('programme_type', 10)->nullable();
            $t->string('delivery_format', 15)->default('self_paced');
            $t->unsignedInteger('price_cents')->nullable();
            $t->dateTime('opening_at')->nullable();
            $t->dateTime('content_approved_at')->nullable();
        });
        Schema::create('career_paths', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->json('name');
            $t->json('program_codes');
            $t->string('start_level', 1)->default('F');
            $t->string('end_level', 1);
            $t->timestamps();
        });
        Schema::create('founder_seats', function (Blueprint $t) {
            $t->unsignedSmallInteger('number')->primary();
            $t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->dateTime('starts_at');
            $t->dateTime('trial_ends_at');
            $t->dateTime('promotion_ends_at');
            $t->dateTime('reminder_sent_at')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
        });
        Schema::create('mini_briefs', function (Blueprint $t) {
            $t->id();
            $t->string('hub', 3);
            $t->string('first_name', 100);
            $t->text('email');
            $t->string('locale', 2);
            $t->string('token_hash', 64)->unique();
            $t->text('access_url');
            $t->dateTime('consented_at');
            $t->dateTime('delivered_at')->nullable();
            $t->text('submission')->nullable();
            $t->string('attachment')->nullable();
            $t->dateTime('submitted_at')->nullable();
            $t->foreignId('ai_agent_review_id')->nullable()->constrained()->restrictOnDelete();
            $t->dateTime('feedback_delivered_at')->nullable();
            $t->timestamps();
        });
        Schema::create('academy_journal', function (Blueprint $t) {
            $t->id();
            $t->json('title');
            $t->dateTime('publish_at');
            $t->timestamps();
        });
        Schema::create('organization_requests', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10);
            $t->string('plan', 20);
            $t->string('organization');
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('learners');
            $t->boolean('impact')->default(false);
            $t->string('proof_path')->nullable();
            $t->unsignedInteger('monthly_cents');
            $t->unsignedTinyInteger('commission_percent')->default(0);
            $t->unsignedTinyInteger('free_months')->default(0);
            $t->string('status', 20)->default('pending');
            $t->dateTime('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('sharp_evidence', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('program_id')->constrained()->restrictOnDelete();
            $t->string('kind', 20);
            $t->text('body');
            $t->string('status', 20)->default('submitted');
            $t->text('feedback')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->dateTime('reviewed_at')->nullable();
            $t->boolean('sharp_edge')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sharp_evidence', 'organization_requests', 'academy_journal', 'mini_briefs', 'founder_seats', 'career_paths'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('programs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('specialty_id');
            $t->dropColumn(['programme_type', 'delivery_format', 'price_cents', 'opening_at', 'content_approved_at']);
        });
        Schema::dropIfExists('specialties');
    }
};
