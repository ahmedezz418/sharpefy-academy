<?php

namespace App\Services;

use App\Models\{BundleMembership, Invoice, Program, User};
use Illuminate\Support\Facades\DB;

class BundleMemberships
{
    public function current(User $user)
    {
        return BundleMembership::where('user_id', $user->id)->whereNull('cancelled_at')
            ->where('starts_at', '<=', now())->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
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
        $membership = $user->isApproved() && $user->hasRole('student') ? $this->current($user) : null;
        $founder = $user->isApproved() && !$user->isChild() ? \App\Models\FounderSeat::where('user_id',$user->id)->where('starts_at','<=',now())->where('trial_ends_at','>',now())->whereNull('cancelled_at')->exists() : false;
        $launch=app(AcademyLaunch::class);
        $query = Program::query()->where(function($q)use($launch){
            $q->where(fn($legacy)=>\App\Support\PublicSite::listed($legacy)->whereNull('programme_type'));
            if($launch->isOpen())$q->orWhere(fn($p)=>$p->whereNotNull('programme_type')->whereNotNull('content_approved_at')->whereNotNull('opening_at')->where('opening_at','<=',now())->whereHas('lessons',fn($l)=>$l->where('status','published')));
        })->whereNotNull('membership_tier');
        $organization=app(OrganizationEntitlements::class)->active($user);
        if (! $membership && !$founder && !$organization) return $query->whereRaw('1 = 0');
        if(($founder||$organization)&&!$membership) return $query->whereBetween('membership_tier',[1,3]);
        if ($membership->plan_key === 'pass_pole') {
            $query->where('department_id', $membership->invoice->snapshot['department_id'] ?? 0);
        }
        // Course assignment marks eligibility; Pass Pro and Lifetime add benefits,
        // not exclusive courses. Live seats always require separate enrollment.
        if($membership->plan_key==='pass_insight')$query->where(fn($p)=>$p->where('programme_type','Insight')->orWhere(fn($legacy)=>$legacy->whereNull('programme_type')->where('membership_tier',1)));
        return $query->whereBetween('membership_tier', [1,3]);
    }

    public function invoice(User $user, string $key, string $cycle = 'monthly', ?int $departmentId = null): Invoice
    {
        abort_unless($user->isApproved() && $user->hasRole('student') && ! $user->isChild(), 403);
        $plan = config('memberships.plans.'.$key);
        abort_unless($plan, 404);
        abort_unless(in_array($cycle, ['monthly', 'yearly'], true), 422);
        $oneTime = (bool) ($plan['one_time'] ?? false);
        if ($key === 'pass_pole') {
            abort_unless(\App\Models\Department::whereKey($departmentId)->whereIn('slug', ['dai', 'mkt', 'dsn', 'web'])->exists(), 422);
        }
        $amount = $cycle === 'yearly' && ! $oneTime ? $plan['yearly_cents'] : $plan['price_cents'];
        $founder=\App\Models\FounderSeat::where('user_id',$user->id)->whereNull('cancelled_at')->where('trial_ends_at','<=',now())->where('promotion_ends_at','>',now())->first();
        if($founder && $key==='sharpefy_pass' && $cycle==='monthly') $amount=900;
        return DB::transaction(function () use ($user, $key, $plan, $cycle, $oneTime, $amount, $departmentId) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            // One open basket per learner. Do not charge for overlapping memberships.
            abort_if($this->current($user), 409, __('membership.already_active'));
            $existing = Invoice::where('user_id', $user->id)->whereNotNull('membership_key')->where('status', 'open')->first();
            abort_if($existing && $existing->membership_key !== $key, 409, __('membership.open_invoice'));
            if ($existing) {
                abort_if(($existing->snapshot['cycle'] ?? 'monthly') !== $cycle || ($key === 'pass_pole' && ($existing->snapshot['department_id'] ?? null) !== $departmentId), 409, __('membership.open_invoice'));
                return $existing;
            }
            if ($plan['one_time'] ?? false) {
                // Serialize reservations across learners, including the last available place.
                abort_unless(DB::table('membership_inventory')->where('plan_key', $key)->lockForUpdate()->first(), 503);
                $reserved = Invoice::where('membership_key', $key)->whereIn('status', ['open', 'paid'])->count();
                abort_if($reserved >= (int) $plan['seat_limit'], 409, __('membership.sold_out'));
            }
            $names = collect(['ar', 'en', 'fr'])->mapWithKeys(fn ($locale) => [$locale => trans('membership.'.$key, [], $locale)])->all();
            return Invoice::create([
                'number' => app(InvoiceService::class)->nextNumber((int) now()->format('Y')),
                'user_id' => $user->id, 'student_id' => $user->id, 'enrollment_id' => null,
                'membership_key' => $key, 'period_start' => now()->toDateString(),
                'period_end' => ($oneTime ? now() : ($cycle === 'yearly' ? now()->addYearNoOverflow() : now()->addMonthNoOverflow())->subDay())->toDateString(),
                'subtotal_cents' => $amount, 'amount_cents' => $amount, 'currency' => 'EUR',
                'snapshot' => ['program' => $names, 'plan' => $names, 'student' => $user->name, 'membership_tier' => $plan['tier'], 'one_time' => $oneTime, 'cycle' => $cycle, 'department_id' => $key === 'pass_pole' ? $departmentId : null],
            ])->refresh();
        });
    }

    public function activate(Invoice $invoice): void
    {
        BundleMembership::firstOrCreate(['invoice_id' => $invoice->id], [
            'user_id' => $invoice->student_id, 'plan_key' => $invoice->membership_key,
            'tier' => $invoice->snapshot['membership_tier'], 'starts_at' => now(),
            'ends_at' => ($invoice->snapshot['one_time'] ?? config('memberships.plans.'.$invoice->membership_key.'.one_time', false)) ? null : (($invoice->snapshot['cycle'] ?? 'monthly') === 'yearly' ? now()->addYearNoOverflow() : now()->addMonthNoOverflow()),
        ]);
    }
}
