<?php

namespace App\Services;

use App\Models\{AcademicIntervention, Assignment, Attendance, Enrollment, Setting, SkillObservation};

class AcademicWarnings
{
    public function settings(): array
    {
        $saved = Setting::where('key', 'academic_alerts')->value('value');
        return array_replace(config('academics'), is_array($saved) ? $saved : []);
    }

    public function reasons(Enrollment $seat): array
    {
        $c = $this->settings(); $since = now()->subDays($c['alert_window_days']); $reasons = [];
        $absences = Attendance::where('student_id', $seat->student_id)->where('status', 'absent')
            ->whereHas('session', fn ($q) => $q->where('cohort_id', $seat->cohort_id)->where('starts_at', '>=', $since)->where('status', '!=', 'cancelled'))->count();
        if ($absences >= $c['absence_threshold']) $reasons['absence'] = (string) $absences;
        $overdue = Assignment::where('cohort_id', $seat->cohort_id)->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $seat->student_id))
            ->whereBetween('due_at', [$since, now()])->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $seat->student_id))->count();
        if ($overdue >= $c['overdue_threshold']) $reasons['overdue'] = (string) $overdue;
        $skills = SkillObservation::where('enrollment_id', $seat->id)->where('observed_on', '>=', $since->toDateString())->orderBy('observed_on')->orderBy('id')->get()->groupBy('academic_skill_id');
        foreach ($skills as $observations) {
            if ($observations->count() > 1 && $observations->first()->level - $observations->last()->level >= $c['decline_threshold']) {
                $reasons['decline'] = (string) ($observations->first()->level - $observations->last()->level); break;
            }
        }
        return $reasons;
    }

    public function scan(): int
    {
        $created = 0;
        Enrollment::where('status', 'active')->whereHas('student', fn ($q) => $q->where('status', 'approved'))->chunkById(100, function ($seats) use (&$created) {
            foreach ($seats as $seat) \Illuminate\Support\Facades\DB::transaction(function()use($seat,&$created){
            Enrollment::whereKey($seat->id)->lockForUpdate()->firstOrFail();
            foreach ($this->reasons($seat) as $trigger => $reason) {
                // Closed warnings are not recreated while the same evidence remains in the window.
                if (AcademicIntervention::where('enrollment_id', $seat->id)->where('trigger', $trigger)
                    ->where(fn ($q) => $q->where('status', '!=', 'resolved')->orWhere('updated_at', '>=', now()->subDays($this->settings()['alert_window_days'])))->exists()) continue;
                AcademicIntervention::create(['enrollment_id' => $seat->id, 'trigger' => $trigger, 'reason' => $reason]); $created++;
            }
            });
        });
        return $created;
    }
}
