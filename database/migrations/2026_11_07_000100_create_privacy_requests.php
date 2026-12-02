<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('subject_id')->constrained('users');
            $t->string('kind', 20);
            $t->string('status', 20)->default('requested');
            $t->string('path')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'subject_id', 'kind', 'status']);
            $t->index(['kind', 'status', 'created_at']);
        });
        Schema::table('consent_records', function (Blueprint $t) {
            $t->foreignId('subject_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consent_records', fn (Blueprint $t) => $t->dropConstrainedForeignId('subject_id'));
        Schema::dropIfExists('privacy_requests');
    }
};
