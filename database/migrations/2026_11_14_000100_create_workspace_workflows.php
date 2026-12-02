<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workspace_saved_views', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('scope', 16); $t->string('name', 60); $t->json('filters'); $t->timestamps();
            $t->unique(['user_id', 'scope', 'name']);
        });
        Schema::create('workspace_bulk_reviews', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('payload'); $t->string('fingerprint', 64);
            $t->dateTime('expires_at')->index(); $t->dateTime('used_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('workspace_bulk_reviews'); Schema::dropIfExists('workspace_saved_views');
    }
};
