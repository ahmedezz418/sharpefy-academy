<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 24);
            $t->string('provider', 24);
            $t->longText('turns')->nullable(); // encrypted array, redacted before storage
            $t->timestamps();
        });
        Schema::create('assistant_budgets', function (Blueprint $t) {
            $t->string('month', 7)->primary();
            $t->unsignedInteger('reserved_cents')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_budgets');
        Schema::dropIfExists('assistant_conversations');
    }
};
