<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Promo codes and supported seats (masterplan §11). A supported seat is a coupon tied to one person.
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('kind', 16)->default('promo'); // promo | supported_seat
            $table->unsignedTinyInteger('percent_off')->nullable();
            $table->unsignedInteger('amount_off_cents')->nullable();
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('redeemed_count')->default(0);
            $table->dateTime('valid_until')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // only this person may use it
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Gap-free, per-year invoice numbers. The row is locked while a number is taken.
        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last')->default(0);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('active'); // active | cancelled
            $table->boolean('auto_renew')->default(false);   // off until the client opts in (masterplan §1.2)
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 24)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();      // who pays
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete(); // who learns
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end'); // a calendar month, with the number of sessions it holds
            $table->unsignedSmallInteger('sessions_count')->default(0);
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('EUR');
            $table->string('status', 12)->default('open')->index(); // open | paid | void
            $table->json('snapshot'); // what was sold, as it read at the time (program and circle names)
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'period_start']); // one invoice per month per enrolment
            $table->index(['user_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 24);
            // processing | confirmed | failed | cancelled | partially_refunded | refunded (masterplan §13.6)
            $table->string('status', 24)->default('processing')->index();
            $table->unsignedInteger('amount_cents');
            $table->char('currency', 3)->default('EUR');
            $table->string('external_id')->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->unsignedInteger('refunded_cents')->default(0);
            $table->string('failure_reason')->nullable();
            $table->json('meta')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['gateway', 'external_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('reason', 255)->nullable();
            $table->string('external_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Every webhook delivery is recorded once: a retry or a replay does nothing the second time.
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 24);
            $table->string('event_id', 191);
            $table->string('type', 80)->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_id']);
        });
    }

    public function down(): void
    {
        foreach (['webhook_events', 'refunds', 'payments', 'invoices', 'subscriptions', 'invoice_counters', 'coupons'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
