<?php

namespace App\Services;

use App\Models\{ClassSession, TeacherAvailability, User};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicScheduling
{
    public function check(int $teacherId, Carbon $starts, Carbon $ends, ?int $except = null): void
    {
        $conflict = ClassSession::where('status','!=','cancelled')->when($except,fn($q)=>$q->where('id','!=',$except))
            ->where('starts_at','<',$ends)->where('ends_at','>',$starts)->where(fn($q)=>$q->where('substitute_teacher_id',$teacherId)
                ->orWhere(fn($q)=>$q->whereNull('substitute_teacher_id')->whereHas('cohort',fn($c)=>$c->where('teacher_id',$teacherId))))->exists();
        if($conflict) throw ValidationException::withMessages(['starts_at'=>__('academics.schedule_conflict')]);
        $slots=TeacherAvailability::where('teacher_id',$teacherId)->get();
        if($slots->isNotEmpty() && !$slots->contains(function($slot)use($starts,$ends){
            $a=$starts->copy()->setTimezone($slot->timezone);$b=$ends->copy()->setTimezone($slot->timezone);
            return $a->dayOfWeekIso===$slot->weekday && $a->toDateString()===$b->toDateString() && $a->format('H:i:s')>=$slot->starts_at && $b->format('H:i:s')<=$slot->ends_at;
        })) throw ValidationException::withMessages(['starts_at'=>__('academics.outside_availability')]);
    }

    public function reschedule(ClassSession $session, array $data): void
    {
        DB::transaction(function()use($session,$data){
            $locked=ClassSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $teacher=$data['substitute_teacher_id'] ?? $locked->substitute_teacher_id ?? $locked->cohort->teacher_id;
            if(array_key_exists('substitute_teacher_id',$data) && !$data['substitute_teacher_id']) $teacher=$locked->cohort->teacher_id;
            if($teacher) User::whereKey($teacher)->lockForUpdate()->firstOrFail();
            $starts=Carbon::parse($data['starts_at'] ?? $locked->starts_at)->utc();$ends=Carbon::parse($data['ends_at'] ?? $locked->ends_at)->utc();
            if(($data['status'] ?? $locked->status)!=='cancelled' && $teacher) $this->check($teacher,$starts,$ends,$locked->id);
            $locked->forceFill(array_merge($data,['starts_at'=>$starts,'ends_at'=>$ends]))->save();
        });
    }
}
