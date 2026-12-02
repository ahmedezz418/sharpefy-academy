<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\FormSubmission;
use App\Models\Invoice;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardStats
{
    public function for(User $user): array
    {
        abort_unless($user->isApproved(), 403);
        $role = $user->role;
        if (\App\Support\StaffPermissions::custom($user)) { abort_unless($user->staffCan('dashboard.view'), 403); $role = 'admin'; }
        abort_unless(in_array($role, ['admin', 'super_admin', 'teacher', 'student', 'guardian']), 403);
        // Re-read scope before using the cache. Reassignment, suspension and family changes revoke cached data immediately.
        $children = $role === 'guardian' ? $user->children()->with('roles')->orderBy('id')->get() : collect([$user]);
        $cohorts = $role === 'teacher'
            ? Cohort::where('teacher_id', $user->id)->whereIn('status', ['planned', 'started'])->pluck('id')->all()
            : Enrollment::whereIn('student_id', $children->filter->isApproved()->pluck('id'))->where('status', 'active')
                ->whereHas('cohort', fn ($q) => $q->whereIn('status', ['planned', 'started']))->pluck('cohort_id')->unique()->values()->all();
        $seatScope = Enrollment::whereIn('student_id', $children->pluck('id'))->orderBy('id')->get(['student_id', 'cohort_id', 'status']);
        $key = 'dashboard:008:'.hash('sha256', json_encode([$user->id, $role, app()->getLocale(), $children->map->only(['id', 'name', 'status', 'guardian_id']), $cohorts, $seatScope]));

        return Cache::remember($key, 30, function () use ($user, $role, $children, $cohorts) {
            $learners = in_array($role, ['student', 'guardian']) ? $this->learners($children) : [];
            $data = match ($role) {
                'admin', 'super_admin' => $this->admin(),
                'teacher' => $this->teacher($cohorts),
                'student' => $learners[$user->id],
                'guardian' => ['children' => $children->map(fn ($child) => ['id' => $child->id, 'name' => $child->name, 'stats' => $learners[$child->id]])->all(),
                    'invoices_due' => Invoice::where('user_id', $user->id)->where('status', 'open')->count(),
                    'amount_due_cents' => (int) Invoice::where('user_id', $user->id)->where('status', 'open')->sum('amount_cents')],
            };

            return ['role' => $role, 'generated_at' => now()->toIso8601String(), 'cache_seconds' => 30, 'currency' => 'EUR', 'reporting_timezone' => 'UTC'] + $data;
        });
    }

    private function admin(): array
    {
        // At most 180 daily aggregates, never load payment records or run one query per sparkline point.
        $daily = Payment::whereNotNull('confirmed_at')->whereBetween('confirmed_at', [now()->startOfDay()->subDays(179), now()])
            ->selectRaw('DATE(confirmed_at) as day, SUM(amount_cents) as cents')->groupByRaw('DATE(confirmed_at)')->pluck('cents', 'day');
        $revenue = [];
        foreach ([7, 30, 90] as $days) {
            $start = now()->startOfDay()->subDays($days - 1);
            $current = $daily->filter(fn ($amount, $day) => $day >= $start->toDateString())->sum();
            $previous = $daily->filter(fn ($amount, $day) => $day >= $start->copy()->subDays($days)->toDateString() && $day < $start->toDateString())->sum();
            $revenue[$days] = ['gross_confirmed_cents' => (int) $current, 'previous_cents' => (int) $previous, 'delta_cents' => (int) ($current - $previous)];
        }
        // Gross captured money, including subsequently refunded captures; refunds are not revenue here.
        $series = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $series[] = ['date' => $day, 'cents' => (int) ($daily[$day] ?? 0)];
        }
        $circles = Cohort::whereIn('status', ['planned', 'started'])->pluck('id')->all();

        return ['users' => User::count(), 'pending_approvals' => User::where('status', 'pending')->count(), 'revenue' => $revenue,
            'revenue_series' => $series, 'seats_filled' => Enrollment::whereIn('cohort_id', $circles)->whereIn('status', EnrollmentStatus::seatHolding())->count(),
            'seat_capacity' => (int) Cohort::whereIn('id', $circles)->sum('capacity'),
            'sessions_today' => $this->sessions($circles, true),
            'awaiting_transfers' => Payment::where('gateway', 'bank_transfer')->where('status', 'processing')->count(),
            'open_requests' => FormSubmission::whereIn('status', ['new', 'reviewing'])->count(),
            'submissions_waiting' => Submission::where('status', 'submitted')->count(),
            'attendance_rate' => $this->attendance($circles)];
    }

    private function teacher(array $cohorts): array
    {
        $remaining = DB::table('class_sessions as s')->join('enrollments as e', 'e.cohort_id', '=', 's.cohort_id')
            ->join('users as u', 'u.id', '=', 'e.student_id')->whereNull('u.deleted_at')->where('u.status', 'approved')
            ->leftJoin('attendances as a', fn ($join) => $join->on('a.class_session_id', '=', 's.id')->on('a.student_id', '=', 'e.student_id'))
            ->whereIn('s.cohort_id', $cohorts)->where('e.status', 'active')->where('s.status', '!=', 'cancelled')
            ->whereBetween('s.ends_at', [now()->subDays(30), now()])->whereNull('a.id')->count();
        $circles = Cohort::whereIn('id', $cohorts)->get(['id', 'program_id', 'name']);
        $seats = Enrollment::whereIn('cohort_id', $cohorts)->where('status', 'active')->whereHas('student', fn ($q) => $q->where('status', 'approved'))->get(['student_id', 'cohort_id']);
        $progress = $this->progressMap($seats->pluck('student_id')->unique()->all(), $circles->pluck('program_id')->unique()->all());

        return ['sessions_today' => $this->sessions($cohorts, true), 'attendance_to_mark' => $remaining,
            'submissions_waiting' => Submission::where('status', 'submitted')->whereHas('assignment', fn ($q) => $q->whereIn('cohort_id', $cohorts))->count(),
            'attendance_rate' => $this->attendance($cohorts),
            'class_progress' => $circles->map(function ($cohort) use ($seats, $progress) {
                $students = $seats->where('cohort_id', $cohort->id)->pluck('student_id')->unique();
                $percentages = $students->map(fn ($id) => $progress[$id][$cohort->program_id]['percent'] ?? 0);

                return ['cohort_id' => $cohort->id, 'name' => $cohort->name, 'students' => $students->count(), 'percent' => $percentages->isEmpty() ? 0 : (int) round($percentages->avg())];
            })->all()];
    }

    private function learners(Collection $students): array
    {
        $seats = Enrollment::whereIn('student_id', $students->filter(fn ($s) => $s->isApproved() && $s->hasRole('student'))->pluck('id'))
            ->where('status', 'active')->whereHas('cohort', fn ($q) => $q->whereIn('status', ['planned', 'started']))->get(['student_id', 'cohort_id']);
        $circles = Cohort::whereIn('id', $seats->pluck('cohort_id'))->get(['id', 'program_id']);
        $progress = $this->progressMap($students->pluck('id')->all(), $circles->pluck('program_id')->unique()->all());
        $tasks = DB::table('assignments as a')->join('enrollments as e', 'e.cohort_id', '=', 'a.cohort_id')
            ->leftJoin('submissions as s', fn ($join) => $join->on('s.assignment_id', '=', 'a.id')->on('s.student_id', '=', 'e.student_id')->whereIn('s.status', ['submitted', 'accepted']))
            ->whereIn('e.cohort_id', $seats->pluck('cohort_id'))->whereIn('e.student_id', $seats->pluck('student_id'))->where('e.status', 'active')
            ->where(fn ($q) => $q->whereNull('a.student_id')->orWhereColumn('a.student_id', 'e.student_id'))->whereNull('s.id')
            ->orderBy('a.due_at')->get(['a.id', 'a.title', 'a.due_at', 'e.student_id', 'e.cohort_id']);
        // One nearest upcoming occurrence per cohort, so one child's busy calendar cannot hide another child's next session.
        $nearest = ClassSession::whereIn('cohort_id', $seats->pluck('cohort_id'))->whereIn('status', ['scheduled', 'live'])->where('ends_at', '>', now())
            ->selectRaw('cohort_id, MIN(starts_at) as nearest_start')->groupBy('cohort_id');
        $sessions = ClassSession::joinSub($nearest, 'nearest', fn ($join) => $join->on('class_sessions.cohort_id', '=', 'nearest.cohort_id')->on('class_sessions.starts_at', '=', 'nearest.nearest_start'))
            ->whereIn('status', ['scheduled', 'live'])->where('ends_at', '>', now())->orderBy('starts_at')->get(['class_sessions.id', 'class_sessions.cohort_id', 'number', 'starts_at', 'ends_at']);

        return $students->mapWithKeys(function ($student) use ($seats, $circles, $progress, $tasks, $sessions) {
            $cohorts = $seats->where('student_id', $student->id)->pluck('cohort_id');
            $programs = $circles->whereIn('id', $cohorts)->pluck('program_id')->unique();
            $parts = $programs->map(fn ($id) => $progress[$student->id][$id] ?? ['total' => 0, 'completed' => 0]);
            $total = $parts->sum('total');
            $completed = $parts->sum('completed');
            $next = $sessions->whereIn('cohort_id', $cohorts)->first();

            return [$student->id => ['next_session' => $next ? $this->sessionRow($next) : null,
                'tasks_due' => $tasks->where('student_id', $student->id)->whereIn('cohort_id', $cohorts)->take(12)->map(fn ($a) => ['id' => $a->id, 'title' => $a->title,
                    'due_at' => $a->due_at ? Carbon::parse($a->due_at)->toIso8601String() : null, 'href' => '/work/'.$a->id.'?student_id='.$student->id])->values()->all(),
                'progress' => ['completed' => $completed, 'total' => $total, 'percent' => $total ? (int) round(100 * $completed / $total) : 0],
                'encouragement_key' => 'redesign.encouragement']];
        })->all();
    }

    private function progressMap(array $students, array $programs): array
    {
        $keys = [];
        foreach (Program::whereIn('id', $programs)->get(['id', 'content']) as $program) {
            $keys[$program->id] = [];
            foreach ($program->content['units'] ?? [] as $u => $unit) {
                foreach ($unit['lessons'] ?? [] as $l => $lesson) {
                    $keys[$program->id][] = 'handbook-'.$u.'-'.$l;
                }
            }
        }
        foreach (Lesson::whereIn('program_id', $programs)->where('status', 'published')->get(['id', 'program_id']) as $lesson) {
            $keys[$lesson->program_id][] = 'lesson-'.$lesson->id;
        }
        $done = LessonProgress::whereIn('student_id', $students)->whereIn('program_id', $programs)->whereNotNull('completed_at')->get(['student_id', 'program_id', 'lesson_key']);
        $result = [];
        foreach ($students as $student) {
            foreach ($keys as $program => $valid) {
                $completed = $done->where('student_id', $student)->where('program_id', $program)->whereIn('lesson_key', $valid)->count();
                $total = count($valid);
                $result[$student][$program] = ['completed' => $completed, 'total' => $total, 'percent' => $total ? (int) round(100 * $completed / $total) : 0];
            }
        }

        return $result;
    }

    private function sessions(array $cohorts, bool $today): array
    {
        return ClassSession::whereIn('cohort_id', $cohorts)->whereIn('status', ['scheduled', 'live'])
            ->when($today, fn ($q) => $q->whereBetween('starts_at', [now()->startOfDay(), now()->endOfDay()]), fn ($q) => $q->where('ends_at', '>', now()))
            ->orderBy('starts_at')->limit(12)->get(['id', 'cohort_id', 'number', 'starts_at', 'ends_at'])->map(fn ($s) => $this->sessionRow($s))->all();
    }

    private function sessionRow(ClassSession $session): array
    {
        return ['id' => $session->id, 'cohort_id' => $session->cohort_id, 'number' => $session->number,
            'starts_at' => $session->starts_at->toIso8601String(), 'ends_at' => $session->ends_at->toIso8601String()];
    }

    private function attendance(array $cohorts): ?int
    {
        $query = Attendance::whereHas('session', fn ($q) => $q->whereIn('cohort_id', $cohorts)->whereBetween('starts_at', [now()->subDays(30), now()]));
        $total = (clone $query)->whereIn('status', ['present', 'late', 'absent'])->count();

        return $total ? (int) round(100 * (clone $query)->whereIn('status', ['present', 'late'])->count() / $total) : null;
    }
}
