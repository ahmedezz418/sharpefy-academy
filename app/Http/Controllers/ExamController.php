<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExamRequest;
use App\Models\Cohort;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\ExamService;
use App\Services\LearningAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ExamController extends Controller
{
    public function index(Request $r)
    {
        $u = $r->user();
        $manages = $u->can('create', Exam::class);
        abort_unless($manages || $u->hasAnyRole(['student', 'guardian']), 403);
        $query = Exam::with('cohort:id,name,teacher_id,program_id', 'cohort.program:id,title');
        if ($u->hasRole('teacher')) $query->whereHas('cohort', fn ($q) => $q->where('teacher_id', $u->id));
        elseif ($u->hasRole('student')) {
            $query->where(fn ($q) => $q->whereHas('attempts', fn ($a) => $a->where('student_id', $u->id))
                ->orWhere(fn ($e) => $e->where('status', 'open')->whereIn('cohort_id', app(LearningAccess::class)->seats($u)->select('cohort_id'))));
        } elseif ($u->hasRole('guardian')) {
            $query->whereHas('attempts', fn ($a) => $a->whereIn('student_id', $u->children()->select('id')));
        }
        $query->withCount('attempts');
        return Inertia::render('Exams/Index', ['canManage' => $manages, 'exams' => $query->latest('id')->paginate(15)->through(function ($exam) use ($u, $manages) {
            return $this->summary($exam) + ['attempts_count' => $manages ? $exam->attempts_count : null,
                'submitted' => $u->hasRole('student') && $exam->attempts()->where('student_id', $u->id)->exists()];
        })]);
    }

    public function create(Request $r)
    {
        Gate::authorize('create', Exam::class);
        return Inertia::render('Exams/Editor', ['exam' => null, 'cohorts' => $this->cohorts($r), 'bank' => $this->bank($r)]);
    }

    public function store(ExamRequest $r, ExamService $service)
    {
        Gate::authorize('create', Exam::class);
        $d = $r->validated();
        $cohort = $this->cohortsQuery($r)->whereKey($d['cohort_id'])->firstOrFail();
        $exam = Exam::create(['cohort_id' => $cohort->id, 'created_by' => $r->user()->id, 'title' => $d['title'],
            'instructions' => $d['instructions'] ?? null, 'questions' => $service->questions($d['questions']), 'duration_minutes' => $d['duration_minutes'] ?? null, 'pass_percent' => $d['pass_percent'] ?? 60, 'draw_count' => $d['draw_count'] ?? null, 'shuffle_options' => $d['shuffle_options'] ?? false]);
        return redirect('/exams/'.$exam->id);
    }

    public function edit(Request $r, Exam $exam)
    {
        Gate::authorize('update', $exam);
        abort_unless($exam->status === 'draft', 403);
        return Inertia::render('Exams/Editor', ['exam' => $this->summary($exam) + ['questions' => $this->editableQuestions($exam)], 'cohorts' => $this->cohorts($r), 'bank' => $this->bank($r)]);
    }

    public function update(ExamRequest $r, Exam $exam, ExamService $service)
    {
        Gate::authorize('update', $exam);
        $d = $r->validated();
        // A saved exam stays attached to the same cohort, including after a teacher reassignment.
        if ((int) $d['cohort_id'] !== $exam->cohort_id) throw ValidationException::withMessages(['cohort_id' => __('exams.same_cohort')]);
        DB::transaction(function () use ($exam, $d, $service) {
            $locked = Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') throw ValidationException::withMessages(['exam' => __('exams.frozen')]);
            $locked->update(['title' => $d['title'], 'instructions' => $d['instructions'] ?? null, 'questions' => $service->questions($d['questions']), 'duration_minutes' => $d['duration_minutes'] ?? null, 'pass_percent' => $d['pass_percent'] ?? 60, 'draw_count' => $d['draw_count'] ?? null, 'shuffle_options' => $d['shuffle_options'] ?? false]);
        });
        return redirect('/exams/'.$exam->id);
    }

    public function state(Request $r, Exam $exam)
    {
        Gate::authorize('update', $exam);
        $d = $r->validate(['status' => 'required|in:open,closed']);
        DB::transaction(function () use ($exam, $d, $r) {
            $locked = Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            if ($d['status'] === 'closed' && $locked->status === 'draft') {
                throw ValidationException::withMessages(['status' => __('exams.open_first')]);
            }
            $locked->update(['status' => $d['status'], 'opened_at' => $locked->opened_at ?? now(),
                'closed_at' => $d['status'] === 'closed' ? now() : null]);
            activity('exams')->causedBy($r->user())->performedOn($locked)->event('exam.'.$d['status'])->log('exam.'.$d['status']);
        });
        return back();
    }

    public function show(Request $r, Exam $exam)
    {
        Gate::authorize('view', $exam);
        $manages = $r->user()->can('update', $exam);
        $attempts = $exam->attempts()->with('student:id,name');
        if (! $manages) {
            $ids = $r->user()->hasRole('guardian') ? $r->user()->children()->pluck('id') : [$r->user()->id];
            $attempts->whereIn('student_id', $ids);
        }
        $own = $r->user()->hasRole('student') ? $exam->attempts()->where('student_id', $r->user()->id)->latest('attempt_number')->first() : null;
        $sitting = $r->user()->hasRole('student') ? \App\Models\ExamSitting::where('exam_id', $exam->id)->where('student_id', $r->user()->id)->whereNull('exam_attempt_id')->first() : null;
        $canTake = $r->user()->hasRole('student') && ($sitting || app(ExamService::class)->unlocked($exam,$r->user())) && (!$own || $own->attempt_number < app(ExamService::class)->allowed($exam, $r->user())) && $exam->status === 'open' &&
            app(LearningAccess::class)->seats($r->user())->where('cohort_id', $exam->cohort_id)->exists();
        $questions = $manages || ($canTake && (!$exam->duration_minutes || $sitting)) ? array_map(function ($q) use ($manages) {
            $safe = array_intersect_key($q, array_flip(['id', 'prompt', 'options', 'points']));
            if ($manages) $safe['correct_option_id'] = $q['correct_option_id'];
            return $safe;
        }, $manages ? $exam->questions : ($sitting?->questions ?? $exam->questions)) : [];
        return Inertia::render('Exams/Show', ['exam' => array_replace($this->summary($exam), (!$manages && $sitting) ? ['questions_count'=>count($sitting->questions),'max_score'=>array_sum(array_column($sitting->questions,'points'))] : []), 'questions' => $questions,
            'canManage' => $manages, 'canTake' => $canTake, 'progressionLocked' => $r->user()->hasRole('student') && !$sitting && !app(ExamService::class)->unlocked($exam,$r->user()), 'sitting' => $sitting?->only(['id','answers','started_at','expires_at','attempt_number','answers_revision']), 'serverNow' => now()->toIso8601String(),
            'students' => $manages ? $exam->cohort->enrollments()->where('status','active')->with('student:id,name')->get()->map(fn($e) => ['id'=>$e->student_id,'name'=>$e->student->name]) : [], 'ownAttempt' => $own?->id,
            'attempts' => $attempts->latest('submitted_at')->paginate(25)->through(fn ($a) => $this->attemptSummary($a))]);
    }

    public function submit(Request $r, Exam $exam, ExamService $service)
    {
        Gate::authorize('view', $exam);
        $d = $r->validate(['answers' => 'present|array|max:100', 'sitting_id' => 'nullable|integer']);
        $attempt = $service->submit($exam, $r->user(), $d['answers'], $d['sitting_id'] ?? null);
        return redirect('/exams/'.$exam->id.'/results/'.$attempt->id);
    }

    public function result(Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($attempt->exam_id === $exam->id, 404);
        Gate::authorize('view', $attempt);
        return Inertia::render('Exams/Result', ['exam' => $this->summary($exam),
            'attempt' => $this->attemptSummary($attempt->load('student:id,name')) + ['review' => $attempt->review]]);
    }

    public function start(Request $r, Exam $exam, ExamService $service)
    {
        Gate::authorize('view', $exam); $service->start($exam, $r->user()); return back();
    }

    public function autosave(Request $r, Exam $exam, ExamService $service)
    {
        Gate::authorize('view', $exam);
        $d=$r->validate(['sitting_id'=>'required|integer', 'answers'=>'present|array|max:100','revision'=>'required|integer|min:0']);
        $s=\App\Models\ExamSitting::whereKey($d['sitting_id'])->where('exam_id',$exam->id)->where('student_id',$r->user()->id)->firstOrFail();
        $version=$service->saveAnswers($s,$r->user(),$d['answers'],$d['revision']); return response()->json(['saved'=>true,'revision'=>$version]);
    }

    public function retake(Request $r, Exam $exam)
    {
        Gate::authorize('update',$exam);
        $d=$r->validate(['student_id'=>'required|integer','reason'=>'required|string|max:2000']);
        abort_unless($exam->cohort->enrollments()->where('student_id',$d['student_id'])->where('status','active')->exists(),422);
        DB::transaction(function() use($r,$exam,$d){
            Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();
            $count=(int)$exam->attempts()->where('student_id',$d['student_id'])->max('attempt_number');
            abort_if($count<1 || $count>=10,422);
            DB::table('exam_retake_grants')->updateOrInsert(['exam_id'=>$exam->id,'student_id'=>$d['student_id']],
                ['allowed_attempts'=>$count+1,'reason'=>$d['reason'],'granted_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
            activity('exams')->causedBy($r->user())->performedOn($exam)->withProperties($d)->log('retake.granted');
        });return back();
    }

    private function bank(Request $r): array
    {
        return \App\Models\QuestionBankItem::whereIn('cohort_id',$this->cohortsQuery($r)->select('id'))->latest()->limit(300)->get()->map(function($item){
            $q=$item->question;
            return ['id'=>$item->id,'cohort_id'=>$item->cohort_id,'difficulty'=>$item->difficulty,'academic_skill_id'=>$item->academic_skill_id,
                'question'=>['prompt'=>$q['prompt'],'options'=>array_column($q['options'],'text'),'points'=>$q['points'],
                    'correct_index'=>array_search($q['correct_option_id'],array_column($q['options'],'id'),true)]];
        })->all();
    }

    private function cohortsQuery(Request $r)
    {
        return Cohort::when(! $r->user()->hasAnyRole(['admin', 'super_admin']), fn ($q) => $q->where('teacher_id', $r->user()->id));
    }

    private function cohorts(Request $r): array
    {
        return $this->cohortsQuery($r)->with('program:id,title')->orderBy('id')->get()->map(fn ($c) =>
            ['id' => $c->id, 'name' => $c->name, 'program' => $c->program->title])->all();
    }

    private function summary(Exam $e): array
    {
        $e->loadMissing('cohort.program');
        return $e->only(['id', 'title', 'instructions', 'status', 'cohort_id', 'duration_minutes', 'pass_percent', 'draw_count', 'shuffle_options']) + [
            'cohort' => $e->cohort->name, 'program' => $e->cohort->program->title,
            'questions_count' => $e->draw_count ?: count($e->questions), 'max_score' => $e->draw_count && $e->draw_count<count($e->questions) ? null : array_sum(array_column($e->questions, 'points'))];
    }

    private function editableQuestions(Exam $e): array
    {
        return array_map(fn ($q) => ['prompt' => $q['prompt'], 'options' => array_column($q['options'], 'text'),
            'points' => $q['points'], 'correct_index' => array_search($q['correct_option_id'], array_column($q['options'], 'id'), true)], $e->questions);
    }

    private function attemptSummary(ExamAttempt $a): array
    {
        return $a->only(['id', 'score', 'max_score', 'submitted_at', 'attempt_number', 'passed']) + ['student' => $a->student?->name ?? __('academics.unavailable'),
            'percentage' => round(100 * $a->score / max(1, $a->max_score), 1)];
    }
}
