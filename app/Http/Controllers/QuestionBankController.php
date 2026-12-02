<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExamRequest;
use App\Models\{AcademicSkill, Cohort, QuestionBankItem};
use App\Services\{ExamService, LearningAccess};
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuestionBankController extends Controller
{
    public function index(Request $r, LearningAccess $access)
    {
        $q = Cohort::query();
        if (!$r->user()->staffCan('teaching.manage')) { abort_unless($r->user()->hasRole('teacher'),403); $q->where('teacher_id',$r->user()->id); }
        $cohorts=$q->with('program:id,title')->get();
        return Inertia::render('Exams/Bank', ['cohorts'=>$cohorts->map(fn($c)=>['id'=>$c->id,'name'=>$c->name,'program'=>$c->program->title,'program_id'=>$c->program_id]),
            'skills'=>AcademicSkill::whereIn('program_id',$cohorts->pluck('program_id'))->where('active',true)->get(['id','program_id','name']),
            'items'=>QuestionBankItem::whereIn('cohort_id',$cohorts->pluck('id'))->latest()->paginate(25)->through(fn($b)=>[
                'id'=>$b->id,'cohort_id'=>$b->cohort_id,'difficulty'=>$b->difficulty,'academic_skill_id'=>$b->academic_skill_id,
                'prompt'=>$b->question['prompt'],'options'=>array_column($b->question['options'],'text'),'points'=>$b->question['points'],
                'correct_index'=>array_search($b->question['correct_option_id'],array_column($b->question['options'],'id'),true)])]);
    }

    public function store(ExamRequest $r, LearningAccess $access, ExamService $service)
    {
        $d=$r->validated(); $c=Cohort::findOrFail($d['cohort_id']); abort_unless($access->cohort($r->user(),$c),403);
        $extra=$r->validate(['difficulty'=>'required|in:easy,medium,hard','academic_skill_id'=>'nullable|integer']);
        if ($extra['academic_skill_id'] ?? null) abort_unless(AcademicSkill::whereKey($extra['academic_skill_id'])->where('program_id',$c->program_id)->exists(),422);
        foreach($service->questions($d['questions']) as $question) QuestionBankItem::create($extra+['question'=>$question,'cohort_id'=>$c->id,'created_by'=>$r->user()->id]);
        return back();
    }

    public function destroy(Request $r, QuestionBankItem $item, LearningAccess $access)
    {
        abort_unless($access->cohort($r->user(),$item->cohort),403); $item->delete(); return back();
    }

    public function update(ExamRequest $r, QuestionBankItem $item, LearningAccess $access, ExamService $service)
    {
        abort_unless($access->cohort($r->user(),$item->cohort),403);
        $d=$r->validated();abort_unless((int)$d['cohort_id']===$item->cohort_id,422);
        $extra=$r->validate(['questions'=>'array|size:1','difficulty'=>'required|in:easy,medium,hard','academic_skill_id'=>'nullable|integer']);
        if($extra['academic_skill_id'] ?? null) abort_unless(AcademicSkill::whereKey($extra['academic_skill_id'])->where('program_id',$item->cohort->program_id)->exists(),422);
        $item->update(['question'=>$service->questions($d['questions'])[0],'difficulty'=>$extra['difficulty'],'academic_skill_id'=>$extra['academic_skill_id'] ?? null]);return back();
    }
}
