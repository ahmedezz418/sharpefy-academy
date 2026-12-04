<?php

namespace App\Services;

use App\Models\{BundleMembership, Invoice, Payment, Program, User, ClassSession, Submission};
use Carbon\Carbon;

class WorkspaceInsights
{
    public function tasks(User $actor): array
    {
        abort_unless($actor->isApproved() && $actor->staffCan('dashboard.view'), 403);
        $groups = [];
        if ($actor->staffCan('users.manage')) {
            $query = User::where('status', 'pending')->whereHas('roles', fn ($q) => $q->whereIn('name', ['student', 'teacher', 'guardian']));
            $groups[] = ['key' => 'approvals', 'priority' => 'high', 'count' => (clone $query)->count(), 'href' => '/admin/users?status=pending',
                'items' => $query->oldest('id')->limit(5)->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'href' => '/admin/users?q='.rawurlencode($u->email ?: $u->username ?: $u->name), 'can_approve' => $actor->can('manage', $u)])];
        }
        if ($actor->staffCan('payments.manage')) {
            foreach (['transfers' => ['processing', 'bank_transfer'], 'failed' => ['failed', null]] as $key => [$status, $gateway]) {
                $query = Payment::where('status', $status)->when($gateway, fn ($q) => $q->where('gateway', $gateway));
                // Failed checkouts are operational follow-up; never automatically retry charges.
                if ($key === 'failed') $query->where('created_at', '>=', now()->subDays(30))->whereHas('invoice', fn ($q) => $q->where('status', 'open'));
                $groups[] = ['key' => $key, 'priority' => $key === 'transfers' ? 'high' : 'normal', 'count' => (clone $query)->count(), 'href' => '/admin/payments?status='.$status,
                    'items' => $query->with('invoice')->oldest('id')->limit(5)->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->invoice?->number ?? (string) $p->id, 'href' => '/admin/payments?status='.$status])];
            }
        }
        if ($actor->staffCan('courses.manage')) {
            $query = app(CourseReadiness::class)->filter(Program::whereNotIn('state', ['closed', 'archived']), 'needs_work');
            $groups[] = ['key' => 'courses', 'priority' => 'normal', 'count' => (clone $query)->count(), 'href' => '/admin/programs?readiness=needs_work',
                'items' => $query->oldest('id')->limit(5)->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->title, 'href' => '/admin/programs/'.$p->id.'#course-readiness'])];
        }
        return ['groups' => $groups, 'updated_at' => now()->toIso8601String()];
    }
    public function membership(User $student): ?array
    {
        if (! $student->isApproved() || ! $student->hasRole('student') || $student->isChild()) return null;
        $service = app(BundleMemberships::class);
        $current = $service->current($student);
        $latest = $current ?? BundleMembership::where('user_id', $student->id)->latest('id')->first();
        $pending = Invoice::where('user_id', $student->id)->whereNotNull('membership_key')->where('status', 'open')->exists();
        return ['status' => $current ? 'active' : ($latest && $latest->ends_at?->isPast() ? 'expired' : 'inactive'),
            'plan' => $latest ? __('membership.'.$latest->plan_key) : null,
            'ends_at' => $latest?->ends_at?->toIso8601String(), 'days_left' => $current?->ends_at ? (int) ceil(max(0, now()->diffInSeconds($current->ends_at, false)) / 86400) : 0,
            'courses_count' => $service->courses($student)->count(), 'pending' => $pending,
            'action_url' => $pending ? '/billing' : ($current ? '/memberships' : '/'.$student->locale.'/pricing')];
    }
    public function week(User $teacher, ?string $date): array
    {
        abort_unless($teacher->isApproved() && $teacher->hasRole('teacher'), 403);
        $zone = in_array($teacher->timezone, \DateTimeZone::listIdentifiers(), true) ? $teacher->timezone : config('app.timezone');
        $start = ($date ? Carbon::createFromFormat('!Y-m-d', $date, $zone) : now($zone))->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addWeek();
        $sessions = ClassSession::whereHas('cohort', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->where('starts_at', '<', $end->copy()->utc())->where('ends_at', '>', $start->copy()->utc())
            ->with('cohort.program')->orderBy('starts_at')->get();
        return ['week' => $start->toDateString(), 'timezone' => $zone, 'previous' => $start->copy()->subWeek()->toDateString(), 'next' => $end->toDateString(),
            'days' => collect(range(0, 6))->map(fn ($n) => ['date' => $start->copy()->addDays($n)->toDateString()]),
            'sessions' => $sessions->map(fn ($s) => ['id' => $s->id, 'date' => max($start->toDateString(), $s->starts_at->copy()->timezone($zone)->toDateString()), 'starts_at' => $s->starts_at->toIso8601String(), 'ends_at' => $s->ends_at->toIso8601String(),
                'program' => $s->cohort->program->title, 'cohort' => $s->cohort->name, 'status' => $s->status, 'href' => '/teaching/sessions/'.$s->id]),
            'review_count' => Submission::where('status', 'submitted')->whereHas('assignment.cohort', fn ($q) => $q->where('teacher_id', $teacher->id))->count()];
    }
}
