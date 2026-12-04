<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\OrganizationRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrganizationEntitlements
{
    public function active(User $user): bool
    {
        if (! $user->isApproved() || ! $user->hasRole('student') || $user->isChild()) {
            return false;
        }
        $ids = DB::table('academy_space_members')->where('user_id', $user->id)->whereNotNull('accepted_at')->pluck('organization_request_id');
        foreach (OrganizationRequest::whereIn('id', $ids)->where('status', 'approved')->whereIn('kind', ['access', 'space'])->where('access_until', '>', now())->get() as $org) {
            if ($org->free_months > 0 && $org->approved_at && $org->approved_at->copy()->addMonthsNoOverflow($org->free_months)->isFuture()) {
                return true;
            }
            if (Invoice::where('snapshot->organization_request_id', $org->id)->where('status', 'paid')->whereDate('period_end', '>=', now()->toDateString())->whereHas('payments', fn ($p) => $p->whereIn('status', ['confirmed', 'partially_refunded']))->exists()) {
                return true;
            }
        }

return false;
    }
}
