<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * Creates the invoice for one calendar month of an enrolment, or returns the one that exists.
     * Returns null when there is nothing to charge (no plan, or a plan without a price yet).
     */
    public function createFor(Enrollment $enrollment, ?Carbon $month = null, bool $skipEmpty = false): ?Invoice
    {
        $enrollment->loadMissing('cohort.program', 'cohort.plan', 'student.guardian');
        $cohort = $enrollment->cohort;
        $plan = $cohort->plan;
        if (! $plan || ! $plan->active || (int) $plan->price_cents < 1) {
            return null;
        }

        // The first invoice covers the month the circle starts (or the current month if it already started).
        $base = $month ?? Carbon::parse(max(now()->toDateString(), $cohort->start_date->format('Y-m-d')), $cohort->timezone);
        $start = $base->copy()->startOfMonth();
        $end = $base->copy()->endOfMonth();

        $existing = Invoice::where('enrollment_id', $enrollment->id)->whereDate('period_start', $start->toDateString())->first();
        if ($existing) {
            return $existing;
        }

        // The month is the cohort's own calendar month; sessions are stored in UTC.
        $zoneStart = Carbon::create($start->year, $start->month, 1, 0, 0, 0, $cohort->timezone);
        $sessions = $cohort->sessions()
            ->whereBetween('starts_at', [$zoneStart->copy()->utc(), $zoneStart->copy()->endOfMonth()->utc()])
            ->count();

        // A month with no session is not billed. Decided before a number is taken, so numbers stay gap-free.
        if ($skipEmpty && $sessions === 0) {
            return null;
        }

        $pro=app(BundleMemberships::class)->current($enrollment->student)?->plan_key==='pass_pro';
        $discount=$pro?(int)round($plan->price_cents*.3):0;
        return DB::transaction(fn () => Invoice::create([
            'number' => $this->nextNumber((int) $start->format('Y')),
            // A child never pays: the guardian does.
            'user_id' => $enrollment->student->guardian_id ?? $enrollment->student_id,
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'plan_id' => $plan->id,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'sessions_count' => $sessions,
            'subtotal_cents' => $plan->price_cents,
            'discount_cents' => $discount,
            'amount_cents' => $plan->price_cents-$discount,
            'currency' => $plan->currency,
            'snapshot' => [
                'program' => $cohort->program->getTranslations('title'),
                'plan' => $plan->getTranslations('name'),
                'cohort' => $cohort->name,
                'student' => $enrollment->student->name,
            ],
        ]));
    }

    /** Takes the next number for the year while holding a lock, so two invoices never share one. */
    public function nextNumber(int $year): string
    {
        return DB::transaction(function () use ($year) {
            DB::table('invoice_counters')->insertOrIgnore(['year' => $year, 'last' => 0]);
            $row = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->first();
            $next = $row->last + 1;
            DB::table('invoice_counters')->where('year', $year)->update(['last' => $next]);

            return sprintf('AFI-%d-%06d', $year, $next);
        });
    }

    /**
     * @throws ValidationException with a message from the billing lang file
     */
    public function applyCoupon(Invoice $invoice, string $code, User $by): Invoice
    {
        return DB::transaction(function () use ($invoice, $code, $by) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->guard($invoice->status !== 'open', 'invoice_not_open');
            $this->guard($invoice->coupon_id !== null, 'coupon_already');
            $this->guard($invoice->discount_cents>0,'coupon_already');
            $this->guard($invoice->payments()->where('status', 'processing')->exists(), 'payment_in_progress');

            $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->lockForUpdate()->first();
            $this->guard(! $coupon || ! $coupon->active, 'coupon_invalid');
            $this->guard($coupon->valid_until && $coupon->valid_until->isPast(), 'coupon_expired');
            $this->guard($coupon->max_redemptions !== null && $coupon->redeemed_count >= $coupon->max_redemptions, 'coupon_used_up');
            // A supported seat belongs to one person; it cannot be passed around.
            $this->guard($coupon->user_id !== null && ! in_array($coupon->user_id, [$by->id, $invoice->student_id], true), 'coupon_not_yours');

            $discount = $coupon->discountFor($invoice->subtotal_cents);
            $invoice->forceFill([
                'coupon_id' => $coupon->id,
                'discount_cents' => $discount,
                'amount_cents' => $invoice->subtotal_cents - $discount,
            ])->save();
            $coupon->increment('redeemed_count');

            return $invoice;
        });
    }

    private function guard(bool $failed, string $reason): void
    {
        if ($failed) {
            throw ValidationException::withMessages(['billing' => __('billing.'.$reason)]);
        }
    }
}
