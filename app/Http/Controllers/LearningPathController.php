<?php

namespace App\Http\Controllers;

use App\Models\{AcademicSkill, Assignment, Enrollment, Exam, Lesson, LessonGate, Program};
use App\Services\{ContentService, LearningAccess, LessonProgression};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LearningPathController extends Controller
{
    public function show(Request $r, Program $program, LearningAccess $access, ContentService $content)
    {
        $manage=$access->manages($r->user(),$program);
        $student=$manage?null:$access->student($r->user(),$r->integer('student_id') ?: null);
        abort_unless($manage || $access->active($student,$program),403);
        $needed=collect($program->prerequisites ?? [])->map(function($code)use($student){$p=Program::where('code',$code)->first();return ['code'=>$code,'title'=>$p?->title,'completed'=>$student && $p && Enrollment::where('student_id',$student->id)->where('status','completed')->whereHas('cohort',fn($q)=>$q->where('program_id',$p->id))->exists()];});
        return Inertia::render('Academics/Path',['program'=>['id'=>$program->id,'title'=>$program->title], 'canManage'=>$manage,
            'prerequisites'=>$needed, 'lessons'=>$content->rows($program,$student,$manage),
            'gates'=>$manage?LessonGate::whereIn('lesson_id',$program->lessons()->select('id'))->get()->keyBy('lesson_id'):[],
            'skills'=>$manage?AcademicSkill::where('program_id',$program->id)->where('active',true)->get(['id','name']):[],
            'exams'=>$manage?Exam::whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->get(['id','title','cohort_id']):[],
            'assignments'=>$manage?Assignment::whereNull('student_id')->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->get(['id','title']):[],
            'students'=>$manage?$program->cohorts()->with('enrollments.student:id,name')->get()->flatMap(fn($c)=>$c->enrollments->map(fn($e)=>['id'=>$e->student_id,'name'=>$e->student?->name]))->unique('id')->values():[]]);
    }

    public function save(Request $r, Program $program, Lesson $lesson, LearningAccess $access, LessonProgression $progression)
    {
        abort_unless($access->manages($r->user(),$program) && $lesson->program_id===$program->id,403);
        $progression->save($lesson,$r->all()); activity('academics')->causedBy($r->user())->performedOn($lesson)->log('progression.updated'); return back();
    }

    public function override(Request $r, Program $program, Lesson $lesson, LearningAccess $access)
    {
        abort_unless($access->manages($r->user(),$program) && $lesson->program_id===$program->id,403);
        $d=$r->validate(['student_id'=>'required|integer','reason'=>'required|string|max:2000','revoke'=>'sometimes|boolean']);
        abort_unless(Enrollment::where('student_id',$d['student_id'])->whereIn('status',['active','completed'])->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->exists(),422);
        $q=DB::table('lesson_gate_overrides')->where('lesson_id',$lesson->id)->where('student_id',$d['student_id']);
        if($d['revoke'] ?? false) $q->delete();
        else DB::table('lesson_gate_overrides')->updateOrInsert(['lesson_id'=>$lesson->id,'student_id'=>$d['student_id']],['granted_by'=>$r->user()->id,'reason'=>$d['reason'],'created_at'=>now(),'updated_at'=>now()]);
        activity('academics')->causedBy($r->user())->performedOn($lesson)->withProperties($d)->log('progression.override'); return back();
    }

    public function linkExam(Request $r, Program $program, Lesson $lesson, LearningAccess $access)
    {
        abort_unless($access->manages($r->user(),$program) && $lesson->program_id===$program->id,403);
        $d=$r->validate(['exam_id'=>'required|integer']);
        abort_unless(Exam::whereKey($d['exam_id'])->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->exists(),422);
        abort_unless($lesson->kind==='quiz',422);$lesson->exam_id=$d['exam_id'];$lesson->save();return back();
    }
}
