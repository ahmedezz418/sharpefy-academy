<?php

namespace App\Services;

use App\Models\{AcademicSkill, Assignment, Enrollment, Exam, ExamAttempt, Lesson, LessonGate, LessonProgress, SkillObservation, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LessonProgression
{
    public function reasons(Lesson $lesson, User $student): array
    {
        if (DB::table('lesson_gate_overrides')->where('lesson_id',$lesson->id)->where('student_id',$student->id)->exists()) return [];
        $r=LessonGate::where('lesson_id',$lesson->id)->value('requirements') ?? []; $missing=[];
        if (!empty($r['release_at']) && now()->lt(\Carbon\Carbon::parse($r['release_at']))) $missing[]='release_at';
        foreach ($r['lesson_keys'] ?? [] as $key) if (!LessonProgress::where('program_id',$lesson->program_id)->where('student_id',$student->id)->where('lesson_key',$key)->whereNotNull('completed_at')->exists()) { $missing[]='lessons'; break; }
        if (!empty($r['exam_id']) && !ExamAttempt::where('exam_id',$r['exam_id'])->where('student_id',$student->id)->whereRaw('score * 100 >= max_score * ?',[$r['exam_percent'] ?? 60])->exists()) $missing[]='exam';
        if (!empty($r['assignment_id']) && !DB::table('submissions')->where('assignment_id',$r['assignment_id'])->where('student_id',$student->id)->where('status','accepted')->exists()) $missing[]='assignment';
        if (!empty($r['skill_id'])) {
            $latest=SkillObservation::where('academic_skill_id',$r['skill_id'])->whereIn('enrollment_id',Enrollment::where('student_id',$student->id)->whereHas('cohort',fn($q)=>$q->where('program_id',$lesson->program_id))->select('id'))->orderByDesc('observed_on')->orderByDesc('id')->first();
            if (!$latest || $latest->level < ($r['skill_level'] ?? 1)) $missing[]='skill';
        }
        return $missing;
    }

    public function save(Lesson $lesson, array $data): void
    {
        $r=Validator::make($data, ['requirements'=>'present|array:lesson_keys,exam_id,exam_percent,skill_id,skill_level,assignment_id,release_at',
            'requirements.lesson_keys'=>'sometimes|array|list|max:100','requirements.lesson_keys.*'=>'string|max:100|distinct',
            'requirements.exam_id'=>'nullable|integer','requirements.exam_percent'=>'nullable|integer|between:1,100',
            'requirements.skill_id'=>'nullable|integer','requirements.skill_level'=>'nullable|integer|between:1,4',
            'requirements.assignment_id'=>'nullable|integer','requirements.release_at'=>'nullable|date'])->validate()['requirements'];
        $keys=collect(app(ContentService::class)->rows($lesson->program,drafts:true))->pluck('key')->all();
        $at=array_search('lesson-'.$lesson->id,$keys,true); $prior=array_slice($keys,0,$at===false?0:$at);
        foreach($r['lesson_keys'] ?? [] as $key) if(!in_array($key,$prior,true)) $this->invalid();
        $graph=LessonGate::whereIn('lesson_id',$lesson->program->lessons()->select('id'))->get()->mapWithKeys(fn($g)=>['lesson-'.$g->lesson_id=>$g->requirements['lesson_keys'] ?? []])->all();
        $graph['lesson-'.$lesson->id]=$r['lesson_keys'] ?? [];
        $walk=function($key,$path=[])use(&$walk,$graph){if(in_array($key,$path,true))$this->invalid();foreach($graph[$key] ?? [] as $next)$walk($next,[...$path,$key]);};
        $walk('lesson-'.$lesson->id);
        if(!empty($r['exam_id']) && (!Exam::whereKey($r['exam_id'])->whereHas('cohort',fn($q)=>$q->where('program_id',$lesson->program_id))->exists() || $lesson->exam_id===(int)$r['exam_id'])) $this->invalid();
        if(!empty($r['skill_id']) && !AcademicSkill::whereKey($r['skill_id'])->where('program_id',$lesson->program_id)->exists()) $this->invalid();
        if(!empty($r['assignment_id']) && !Assignment::whereKey($r['assignment_id'])->whereNull('student_id')->whereHas('cohort',fn($q)=>$q->where('program_id',$lesson->program_id))->exists()) $this->invalid();
        if(!empty($r['release_at'])) $r['release_at']=\Carbon\Carbon::parse($r['release_at'])->utc()->toIso8601String();
        DB::transaction(function()use($lesson,$r){
            Lesson::whereKey($lesson->id)->lockForUpdate()->firstOrFail();
            $lesson->free_preview=false; $lesson->save();
            LessonGate::updateOrCreate(['lesson_id'=>$lesson->id],['requirements'=>$r]);
        });
    }

    private function invalid(): never { throw ValidationException::withMessages(['requirements'=>__('academics.invalid')]); }
}
