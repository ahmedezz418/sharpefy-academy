<?php

namespace App\Services;

use App\Models\{User, Enrollment, Cohort, Invoice, BundleMembership, Subscription};
use Spatie\Activitylog\Models\Activity;

class UserWorkspace
{
    public function for(User $actor, User $target): array
    {
        abort_unless($actor->can('viewAny', User::class) && $actor->staffCan('users.manage'), 403);
        $students = $target->hasRole('guardian') ? $target->children()->pluck('id')->push($target->id) : collect([$target->id]);
        $teaching = $target->hasRole('teacher');
        $academics = $teaching ? Cohort::where('teacher_id', $target->id)->with('program')->latest('id')->limit(30)->get()->map(fn ($c) => [
            'id' => $c->id, 'program' => $c->program->title, 'cohort' => $c->name, 'status' => $c->status, 'href' => '/admin/cohorts/'.$c->id,
        ]) : Enrollment::whereIn('student_id', $students)->with('cohort.program')->latest('id')->limit(30)->get()->map(fn ($e) => [
            'id' => $e->id, 'program' => $e->cohort->program->title, 'cohort' => $e->cohort->name, 'status' => $e->status, 'href' => '/admin/cohorts/'.$e->cohort_id,
        ]);
        // Academic details are separate from financial authority.
        if (! $actor->staffCan('courses.manage')) $academics = collect();
        elseif (! $teaching && $target->hasRole('student')) {
            $content = app(BundleMemberships::class)->courses($target)->orderBy('id')->limit(30)->get(['id', 'title'])
                ->map(fn ($p) => ['id' => 'content-'.$p->id, 'program' => $p->title, 'cohort' => __('ops.memberships'), 'status' => 'active', 'href' => '/admin/programs/'.$p->id]);
            $academics = $academics->concat($content);
        }
        $bundles = BundleMembership::where('user_id', $target->id)->with('invoice')->latest('id')->limit(20)->get()->map(fn ($m) => [
            'id' => 'bundle-'.$m->id, 'kind' => 'bundle', 'name' => __('membership.'.$m->plan_key),
            'status' => $m->cancelled_at || $m->invoice?->status !== 'paid' ? 'inactive' : ($m->ends_at->isPast() ? 'expired' : 'active'),
            'starts_at' => $m->starts_at->toIso8601String(), 'ends_at' => $m->ends_at->toIso8601String(),
        ]);
        $live = Subscription::whereHas('enrollment', fn ($q) => $q->whereIn('student_id', $students))->with('plan', 'enrollment.cohort.program')->latest('id')->limit(20)->get()->map(fn ($s) => [
            'id' => 'live-'.$s->id, 'kind' => 'live', 'name' => $s->plan?->name ?? $s->enrollment->cohort->program->title, 'status' => $s->status,
            'starts_at' => $s->created_at->toIso8601String(), 'ends_at' => null,
        ]);
        $finance = $actor->staffCan('payments.manage');
        $invoices = $finance ? Invoice::where(fn ($q) => $q->where('user_id', $target->id)->orWhereIn('student_id', $students))
            ->latest('id')->limit(30)->get()->map(fn ($i) => ['id' => $i->id, 'number' => $i->number, 'amount_cents' => $i->amount_cents, 'currency' => $i->currency, 'status' => $i->status,
                'date' => $i->created_at->toIso8601String(), 'href' => '/admin/payments']) : collect();
        $events = ['user.approved', 'user.rejected', 'user.suspended', 'user.reactivated', 'user.teacher_created', 'impersonation.started', 'impersonation.stopped'];
        $activity = Activity::whereIn('event', $events)->where(fn ($q) => $q->where(fn ($s) => $s->where('subject_type', $target->getMorphClass())->where('subject_id', $target->id))
            ->orWhere(fn ($s) => $s->where('causer_type', $target->getMorphClass())->where('causer_id', $target->id)))
            ->latest('id')->limit(30)->get()->map(fn ($a) => ['id' => $a->id, 'event' => $a->event, 'date' => $a->created_at->toIso8601String()]);
        return ['academics' => $academics->values(), 'academics_allowed' => $actor->staffCan('courses.manage'),
            'memberships' => $bundles->concat($live)->values(), 'invoices' => $invoices->values(), 'finance_allowed' => $finance,
            'activity' => $activity, 'teaching' => $teaching, 'updated_at' => now()->toIso8601String()];
    }
}
