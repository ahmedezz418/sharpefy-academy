<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('programs', fn (Blueprint $t) => $t->unsignedTinyInteger('membership_tier')->nullable()->index());
        Schema::table('invoices', function (Blueprint $t) {
            $t->unsignedBigInteger('enrollment_id')->nullable()->change();
            $t->string('membership_key', 20)->nullable()->index();
        });
        Schema::create('bundle_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $t->string('plan_key', 20);
            $t->unsignedTinyInteger('tier');
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'ends_at']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('bundle_memberships');
        Schema::table('invoices', fn (Blueprint $t) => $t->dropColumn('membership_key'));
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn('membership_tier'));
        // Keep enrollment_id nullable: restoring NOT NULL would discard bundle invoices.
    }
};
