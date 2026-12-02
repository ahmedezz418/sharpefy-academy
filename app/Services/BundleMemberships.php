<?php

namespace App\Services;

use App\Models\{BundleMembership, Invoice, Program, User};
use Illuminate\Support\Facades\DB;

class BundleMemberships
{
    public function current(User $user)
    {
        return BundleMembership::where('user_id', $user->id)->whereNull('cancelled_at')
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())
            ->whereHas('invoice', fn ($q) => $q->where('status', 'paid')->whereHas('payments',
                fn ($p) => $p->whereIn('status', ['confirmed', 'partially_refunded'])))
            ->orderByDesc('tier')->orderByDesc('ends_at')->first();
    }

    public function tier(User $user): int
    {
        return $user->isApproved() && $user->hasRole('student') ? (int) ($this->current($user)?->tier ?? 0) : 0;
    }

    public function courses(User $user)
    {
        return \App\Support\PublicSite::listed(Program::query())
            ->whereNotNull('membership_tier')->whereBetween('membership_tier', [1, $this->tier($user)]);
    }

    public function invoice(User $user, string $key): Invoice
    {
        abort_unless($user->isApproved() && $user->hasRole('student') && ! $user->isChild(), 403);
        $plan = config('memberships.plans.'.$key);
        abort_unless($plan, 404);
        return DB::transaction(function () use ($user, $key, $plan) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            // One open basket per learner. Do not charge for overlapping memberships.
            abort_if($this->current($user), 409, __('membership.already_active'));
            $existing = Invoice::where('user_id', $user->id)->whereNotNull('membership_key')->where('status', 'open')->first();
            abort_if($existing && $existing->membership_key !== $key, 409, __('membership.open_invoice'));
            if ($existing) return $existing;
            $names = collect(['ar', 'en', 'fr'])->mapWithKeys(fn ($locale) => [$locale => trans('membership.'.$key, [], $locale)])->all();
            return Invoice::create([
                'number' => app(InvoiceService::class)->nextNumber((int) now()->format('Y')),
                'user_id' => $user->id, 'student_id' => $user->id, 'enrollment_id' => null,
                'membership_key' => $key, 'period_start' => now()->toDateString(),
                'period_end' => now()->addMonthNoOverflow()->subDay()->toDateString(),
                'subtotal_cents' => $plan['price_cents'], 'amount_cents' => $plan['price_cents'], 'currency' => 'EUR',
                'snapshot' => ['program' => $names, 'plan' => $names, 'student' => $user->name, 'membership_tier' => $plan['tier']],
            ])->refresh();
        });
    }

    public function activate(Invoice $invoice): void
    {
        BundleMembership::firstOrCreate(['invoice_id' => $invoice->id], [
            'user_id' => $invoice->student_id, 'plan_key' => $invoice->membership_key,
            'tier' => $invoice->snapshot['membership_tier'], 'starts_at' => now(), 'ends_at' => now()->addMonthNoOverflow(),
        ]);
    }
}
