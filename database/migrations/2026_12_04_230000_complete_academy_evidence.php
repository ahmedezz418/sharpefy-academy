<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programme_purchases', function (Blueprint $t) {
            $t->unique(['invoice_id', 'program_id']);
            $t->dropUnique(['invoice_id']);
        });
        Schema::table('certificates', fn (Blueprint $t) => $t->foreignId('career_path_id')->nullable()->constrained()->restrictOnDelete());
        Schema::table('sharp_evidence', fn (Blueprint $t) => $t->unsignedSmallInteger('sprint_number')->nullable());
        Schema::table('founder_seats', fn (Blueprint $t) => $t->dateTime('activated_at')->nullable());
        Schema::create('academy_contacts', function (Blueprint $t) {
            $t->id();
            $t->string('first_name', 100);
            $t->text('email');
            $t->string('topic', 30);
            $t->text('message');
            $t->string('locale', 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_contacts');
        Schema::table('sharp_evidence', fn (Blueprint $t) => $t->dropColumn('sprint_number'));
        Schema::table('certificates', fn (Blueprint $t) => $t->dropConstrainedForeignId('career_path_id'));
    }
};
