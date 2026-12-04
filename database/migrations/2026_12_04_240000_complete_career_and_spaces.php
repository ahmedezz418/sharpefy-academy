<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sharp_evidence', fn (Blueprint $t) => $t->foreignId('career_path_id')->nullable()->constrained()->restrictOnDelete());
        Schema::table('organization_requests', fn (Blueprint $t) => $t->dateTime('access_until')->nullable());
        Schema::create('academy_space_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_request_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->dateTime('accepted_at')->nullable();
            $t->timestamps();
            $t->unique(['organization_request_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_space_members');
        Schema::table('organization_requests', fn (Blueprint $t) => $t->dropColumn('access_until'));
        Schema::table('sharp_evidence', fn (Blueprint $t) => $t->dropConstrainedForeignId('career_path_id'));
    }
};
