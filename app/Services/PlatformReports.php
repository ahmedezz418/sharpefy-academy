<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class PlatformReports
{
    public function data(array $filters): array
    {
        $from = $filters['from'].' 00:00:00'; $until = \Carbon\Carbon::parse($filters['to'], 'UTC')->addDay()->startOfDay();
        $category = $filters['category_id'] ?? null;
        $seats = DB::table('enrollments as e')->join('cohorts as c', 'c.id', '=', 'e.cohort_id')->join('programs as p', 'p.id', '=', 'c.program_id')->when($category, fn ($q) => $q->where('p.category_id', $category));
        $counts = (clone $seats)->where('e.created_at', '>=', $from)->where('e.created_at', '<', $until)->selectRaw('e.status, COUNT(*) AS total')->groupBy('e.status')->pluck('total', 'status')->all();
        $money = DB::table('payments as pay')->join('invoices as i', 'i.id', '=', 'pay.invoice_id')->join('enrollments as e', 'e.id', '=', 'i.enrollment_id')->join('cohorts as c', 'c.id', '=', 'e.cohort_id')->join('programs as p', 'p.id', '=', 'c.program_id')->where('pay.currency', 'EUR')->when($category, fn ($q) => $q->where('p.category_id', $category));
        $gross = (clone $money)->whereNotNull('pay.confirmed_at')->where('pay.confirmed_at', '>=', $from)->where('pay.confirmed_at', '<', $until)->sum('pay.amount_cents');
        $refunds = (clone $money)->join('refunds as r', 'r.payment_id', '=', 'pay.id')->whereNotNull('pay.confirmed_at')->where('r.created_at', '>=', $from)->where('r.created_at', '<', $until)->sum('r.amount_cents');
        $sessions = DB::table('class_sessions as s')->join('cohorts as c', 'c.id', '=', 's.cohort_id')->join('programs as p', 'p.id', '=', 'c.program_id')
            ->where('s.starts_at', '>=', $from)->where('s.starts_at', '<', $until)->where('s.status', '!=', 'cancelled')->when($category, fn ($q) => $q->where('p.category_id', $category));
        $attendance = (clone $sessions)->join('attendances as a', 'a.class_session_id', '=', 's.id')->selectRaw("COUNT(*) AS recorded, SUM(CASE WHEN a.status IN ('present', 'late') THEN 1 ELSE 0 END) AS attended")->first();
        $duration = DB::connection()->getDriverName() === 'sqlite'
            ? 'MAX(0, ROUND((julianday(s.ends_at) - julianday(s.starts_at)) * 1440))'
            : 'GREATEST(0, TIMESTAMPDIFF(MINUTE, s.starts_at, s.ends_at))';
        $load = (clone $sessions)->whereNotNull('c.teacher_id')->selectRaw('c.teacher_id, COUNT(*) AS sessions, SUM('.$duration.') AS minutes')->groupBy('c.teacher_id')->orderBy('c.teacher_id')->get();
        $total = array_sum($counts); $completed = (int) ($counts['completed'] ?? 0);
        return ['filters' => $filters, 'timezone' => 'UTC', 'currency' => 'EUR', 'enrolments' => $total, 'enrolment_statuses' => $counts,
            'gross_cents' => (int) $gross, 'refund_cents' => (int) $refunds, 'net_cents' => (int) ($gross - $refunds),
            'attendance_recorded' => (int) $attendance->recorded, 'attendance_present_or_late' => (int) $attendance->attended,
            'attendance_percent' => $attendance->recorded ? round(100 * $attendance->attended / $attendance->recorded, 2) : null,
            'completed_enrolments' => $completed, 'completion_percent' => $total ? round(100 * $completed / $total, 2) : null,
            'teacher_load' => $load->map(fn ($r) => ['teacher_id' => $r->teacher_id, 'sessions' => (int) $r->sessions, 'minutes' => (int) $r->minutes])->all()];
    }
}
