<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $t->foreignId('department_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('slug')->unique();
            $t->json('name');
            $t->json('description')->nullable();
            $t->string('icon_key', 80)->nullable();
            $t->string('image_path')->nullable();
            $t->string('colour', 7)->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->boolean('show_on_home')->default(false);
            $t->boolean('featured')->default(false);
            $t->timestamps();
        });
        Schema::table('programs', function (Blueprint $t) {
            $t->foreignId('category_id')->nullable()->constrained()->restrictOnDelete();
            $t->json('tags')->nullable();
            $t->json('extras')->nullable();
            $t->unsignedSmallInteger('access_days')->nullable();
        });
        foreach (DB::table('departments')->orderBy('id')->get() as $d) {
            $id = DB::table('categories')->insertGetId(['department_id' => $d->id, 'slug' => $d->slug, 'name' => $d->name, 'position' => $d->sort, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('programs')->where('department_id', $d->id)->update(['category_id' => $id]);
        }
        Schema::create('instructor_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('slug')->unique();
            $t->string('display_name', 120);
            $t->string('photo_path')->nullable();
            $t->string('derivative_path')->nullable();
            $t->json('headline')->nullable();
            $t->json('bio')->nullable();
            $t->json('specialties')->nullable();
            $t->json('languages')->nullable();
            $t->json('qualifications')->nullable();
            $t->unsignedTinyInteger('experience_years')->nullable();
            $t->char('country', 2)->nullable();
            $t->string('city')->nullable();
            $t->decimal('lat', 5, 2)->nullable();
            $t->decimal('lng', 5, 2)->nullable();
            $t->boolean('public_consent')->default(false);
            $t->timestamp('consented_at')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('visibility', 16)->default('hidden');
            $t->timestamps();
            $t->index(['visibility', 'public_consent', 'approved_at']);
        });
        Schema::table('lessons', function (Blueprint $t) {
            $t->unsignedSmallInteger('duration_minutes')->nullable();
            $t->boolean('free_preview')->default(false);
            $t->foreignId('class_session_id')->nullable()->constrained('class_sessions')->nullOnDelete();
            $t->foreignId('assignment_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('enrollments', fn (Blueprint $t) => $t->timestamp('access_expires_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropColumn('access_expires_at'));
        Schema::table('lessons', function (Blueprint $t) {
            $t->dropConstrainedForeignId('class_session_id');
            $t->dropConstrainedForeignId('assignment_id');
            $t->dropColumn(['duration_minutes', 'free_preview']);
        });
        Schema::dropIfExists('instructor_profiles');
        Schema::table('programs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('category_id');
            $t->dropColumn(['tags', 'extras', 'access_days']);
        });
        Schema::dropIfExists('categories');
    }
};
