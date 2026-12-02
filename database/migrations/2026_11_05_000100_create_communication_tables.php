<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('event');
            $t->string('locale', 2);
            $t->string('url');
            $t->string('dedupe_key')->unique();
            $t->boolean('marketing')->default(false);
            $t->json('delivered')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('in_app_at')->nullable();
            $t->timestamps();
        });
        Schema::create('communication_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->json('channels');
            $t->boolean('marketing')->default(false);
            $t->timestamps();
        });
        Schema::create('consent_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('form_submission_id')->nullable()->index();
            $t->string('purpose');
            $t->string('policy_version');
            $t->boolean('accepted');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['consent_records', 'communication_preferences', 'messages'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
