<?php

namespace App\Services;

use App\Models\Cohort;
use Carbon\Carbon;

/**
 * Turns a cohort's weekly rule into dated sessions.
 *
 * The rule is wall-clock ("Mondays 18:00 in Europe/Paris"). Each occurrence is built in the
 * cohort's own zone and only then converted to UTC, so a daylight-saving change moves the UTC
 * time but never the time the students see.
 */
class SessionScheduler
{
    private const MAX_DAYS = 900;

    /** Creates the sessions that do not exist yet. Existing ones are left untouched. */
    public function generate(Cohort $cohort): int
    {
        return \Illuminate\Support\Facades\DB::transaction(function() use($cohort){
            if($cohort->teacher_id) \App\Models\User::whereKey($cohort->teacher_id)->lockForUpdate()->firstOrFail();
            return $this->generateLocked($cohort);
        });
    }

    private function generateLocked(Cohort $cohort): int
    {
        $program = $cohort->program;
        $total = (int) $program->sessions_count;
        $minutes = max(1, (int) $program->minutes_per_session);
        $weekdays = array_map('intval', $cohort->weekdays ?? []);
        if ($total < 1 || ! $weekdays) {
            return 0;
        }

        $existing = $cohort->sessions()->pluck('number')->all();
        $day = Carbon::parse($cohort->start_date->format('Y-m-d'), $cohort->timezone)->startOfDay();
        $time = substr((string) $cohort->start_time, 0, 8);

        $created = 0;
        $number = 0;
        for ($i = 0; $i < self::MAX_DAYS && $number < $total; $i++, $day->addDay()) {
            if (! in_array($day->dayOfWeekIso, $weekdays, true)) {
                continue;
            }
            $number++;
            if (in_array($number, $existing, true)) {
                continue;
            }

            $starts = $day->copy()->setTimeFromTimeString($time)->utc();
            if ($cohort->teacher_id) app(AcademicScheduling::class)->check($cohort->teacher_id,$starts,$starts->copy()->addMinutes($minutes));
            $cohort->sessions()->create([
                'number' => $number,
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addMinutes($minutes),
            ]);
            $created++;
        }

        return $created;
    }
}
