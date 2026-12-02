<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // A child account may have no email: it signs in with a username.
            $table->string('email')->nullable()->change();
            $table->string('username')->nullable()->unique()->after('email');
            $table->string('phone', 32)->nullable()->after('username');
            $table->string('locale', 5)->default('ar')->after('phone');
            $table->string('timezone', 64)->default('UTC')->after('locale');
            $table->string('status', 16)->default('pending')->index()->after('timezone');
            $table->string('age_group', 16)->nullable()->after('status');
            $table->foreignId('guardian_id')->nullable()->after('age_group')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
            $table->index(['guardian_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guardian_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'username', 'phone', 'locale', 'timezone', 'status', 'age_group',
                'approved_at', 'rejection_reason', 'terms_accepted_at', 'last_login_at',
            ]);
        });
    }
};
