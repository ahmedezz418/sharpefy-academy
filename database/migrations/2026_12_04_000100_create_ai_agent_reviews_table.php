<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_agent_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('agent_name', 40); // Orion, Mira, Lyra, Atlas, etc.
            $table->text('submission_summary'); // Sanitized — never contains email or payment data
            $table->longText('ai_draft')->nullable(); // Null when escalated directly to human team
            $table->longText('final_reply')->nullable();
            $table->string('status', 32)->default('pending_review')->index(); // pending_review | escalated_human | approved_sent | rejected
            $table->string('escalation_reason', 64)->nullable(); // billing_money | account_issue | possible_minor
            $table->timestamp('due_at')->index(); // created_at + 48h SLA
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->json('api_meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_agent_reviews');
    }
};
