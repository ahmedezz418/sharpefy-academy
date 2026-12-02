<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $t) {
            $t->unsignedInteger('builder_revision')->default(0);
            $t->boolean('builder_managed')->default(false);
            $t->string('cover_path')->nullable();
        });
        Schema::create('course_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->json('titles');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::table('lessons', function (Blueprint $t) {
            $t->foreignId('course_unit_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lessons', fn (Blueprint $t) => $t->dropConstrainedForeignId('course_unit_id'));
        Schema::dropIfExists('course_units');
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn(['builder_revision', 'builder_managed', 'cover_path']));
    }
};
