<?php

namespace App\Services;

use App\Models\{AcademicSkill, Attendance, Certificate, Enrollment, ExamAttempt, Program, SkillObservation, User};
use Illuminate\Support\Facades\DB;

class CertificateReadiness
{
    public function missing(Program $program, User $student): array
    {
        $seats=Enrollment::where('student_id',$student->id)->whereIn('status',['active','completed'])->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->get();
        $missing=[];
        if($seats->isEmpty()) return ['enrollment'];
        if(!in_array($program->state->value,['closed','archived']) && !$seats->contains('status','completed')) $missing[]='completion';
        if(!app(CourseEligibility::class)->certificate($program,$student)) $missing[]='course_rule';
        return array_merge($missing,$this->extraMissing($program,$student));
    }

    public function extraMissing(Program $program, User $student): array
    {
        $r=$program->extras['academic_certificate'] ?? []; $missing=[];
        $program->loadMissing('cohorts:id,program_id');$cohorts=$program->cohorts->pluck('id');
        if(!empty($r['attendance_percent'])) {
            $scheduled=DB::table('class_sessions')->whereIn('cohort_id',$cohorts)->where('ends_at','<=',now())->where('status','!=','cancelled')
                ->whereExists(fn($q)=>$q->selectRaw('1')->from('enrollments')->whereColumn('enrollments.cohort_id','class_sessions.cohort_id')->where('student_id',$student->id)->whereIn('status',['active','completed'])->whereColumn('enrollments.created_at','<=','class_sessions.starts_at'))->pluck('id');
            $attended=Attendance::whereIn('class_session_id',$scheduled)->where('student_id',$student->id)->whereIn('status',['present','late'])->count();
            if($scheduled->isEmpty() || $attended*100/$scheduled->count() < $r['attendance_percent']) $missing[]='attendance';
        }
        $requiredExams=$r['exam_ids'] ?? [];
        $passed=ExamAttempt::whereIn('exam_id',$requiredExams)->where('student_id',$student->id)->whereRaw('score * 100 >= max_score * ?',[$r['exam_percent'] ?? 60])->distinct()->pluck('exam_id')->all();
        if(array_diff($requiredExams,$passed)) $missing[]='exam';
        $requiredSkills=$r['skill_ids'] ?? [];
        $observations=SkillObservation::whereIn('academic_skill_id',$requiredSkills)->whereIn('enrollment_id',Enrollment::where('student_id',$student->id)->select('id'))->orderByDesc('observed_on')->orderByDesc('id')->get()->unique('academic_skill_id')->keyBy('academic_skill_id');
        foreach($requiredSkills as $id) if(!isset($observations[$id]) || $observations[$id]->level < ($r['skill_level'] ?? 3)) {$missing[]='skill';break;}
        return $missing;
    }
}
