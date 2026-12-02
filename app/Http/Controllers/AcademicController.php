<?php

namespace App\Http\Controllers;

use App\Models\{AcademicIntervention, AcademicReport, AcademicSkill, Enrollment, FormSubmission, LearningPlan, SkillObservation};
use App\Services\{AcademicAccess, AcademicRecord, AcademicWarnings};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AcademicController extends Controller
{
    public function index(Request $r, AcademicAccess $access)
    {
        $staff=$r->user()->staffCan('teaching.manage') || $r->user()->hasRole('teacher');
        $q = $access->enrollments($r->user())->with('student:id,name', 'cohort.program:id,title');
        if($staff) $q->withCount(['academicInterventions'=>fn($q)=>$q->where('status','!=','resolved')]);
        if ($r->filled('q')) { $term = $r->validate(['q' => 'string|max:150'])['q']; $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$term.'%')); }
        return Inertia::render('Academics/Index', ['enrollments' => $q->latest('id')->paginate(20)->withQueryString()->through(fn ($e) =>
            ['id' => $e->id, 'student' => $e->student->name, 'program' => $e->cohort->program->title, 'cohort' => $e->cohort->name, 'status' => $e->status,
                'warnings'=>$staff?$e->academic_interventions_count:null]),
            'q' => (string) $r->query('q', ''), 'staff' => $r->user()->staffCan('teaching.manage') || $r->user()->hasRole('teacher')]);
    }

    public function show(Request $r, Enrollment $enrollment, AcademicAccess $access, AcademicRecord $record, AcademicWarnings $warnings)
    {
        abort_unless($access->read($r->user(), $enrollment), 403);
        $manage = $access->manage($r->user(), $enrollment);
        $reports = AcademicReport::where('enrollment_id', $enrollment->id)->when(! $manage, fn ($q) => $q->whereNotNull('approved_at'))->latest('month')->get();
        return Inertia::render('Academics/Dossier', ['enrollmentId' => $enrollment->id, 'canManage' => $manage,
            'record' => $record->snapshot($enrollment), 'skills' => AcademicSkill::where('program_id', $enrollment->cohort->program_id)->where('active', true)->get(['id','name','description']),
            'plan' => LearningPlan::where('enrollment_id', $enrollment->id)->first()?->only(['starting_level','baseline','goal','homework','review_on','form_submission_id']),
            'reports' => $reports->map(fn ($p) => $p->only(['id','month','achievement','priority','next_task','review_on','approved_at','snapshot'])),
            'interventions' => $manage ? AcademicIntervention::where('enrollment_id', $enrollment->id)->latest()->limit(50)->get() : [],
            'warnings' => $manage ? $warnings->reasons($enrollment) : []]);
    }

    public function skill(Request $r, Enrollment $enrollment, AcademicAccess $access)
    {
        abort_unless($access->manage($r->user(), $enrollment), 403);
        $d = $r->validate(['name' => 'required|string|max:200', 'description' => 'nullable|string|max:2000']);
        AcademicSkill::create($d + ['program_id' => $enrollment->cohort->program_id]); return back();
    }

    public function observe(Request $r, Enrollment $enrollment, AcademicAccess $access)
    {
        abort_unless($access->manage($r->user(), $enrollment), 403);
        $d = $r->validate(['academic_skill_id' => ['required', 'integer', Rule::exists('academic_skills','id')->where('program_id',$enrollment->cohort->program_id)->where('active',true)],
            'phase' => 'required|in:baseline,formative,checkpoint,final,retention', 'level' => 'required|integer|between:1,4',
            'evidence' => 'required|string|max:3000', 'observed_on' => 'required|date_format:Y-m-d|before_or_equal:today']);
        $o = SkillObservation::create($d + ['enrollment_id' => $enrollment->id, 'assessed_by' => $r->user()->id]);
        activity('academics')->causedBy($r->user())->performedOn($o)->log('skill.observed'); return back();
    }

    public function plan(Request $r, Enrollment $enrollment, AcademicAccess $access)
    {
        abort_unless($access->manage($r->user(), $enrollment), 403);
        $d = $r->validate(['starting_level' => 'required|string|max:200', 'baseline' => 'required|string|max:3000', 'goal' => 'required|string|max:3000',
            'homework' => 'required|string|max:3000', 'review_on' => 'required|date_format:Y-m-d', 'form_submission_id' => 'nullable|integer']);
        if ($d['form_submission_id'] ?? null) abort_unless(FormSubmission::whereKey($d['form_submission_id'])->whereIn('user_id', array_filter([$enrollment->student_id,$enrollment->student->guardian_id]))
            ->whereHas('form', fn ($q) => $q->where('kind','placement'))->exists(), 422);
        $p = LearningPlan::updateOrCreate(['enrollment_id' => $enrollment->id], $d + ['updated_by' => $r->user()->id]);
        activity('academics')->causedBy($r->user())->performedOn($p)->log('plan.updated'); return back();
    }

    public function report(Request $r, Enrollment $enrollment, AcademicAccess $access, AcademicRecord $record)
    {
        abort_unless($access->manage($r->user(), $enrollment), 403);
        $d = $r->validate(['month' => 'required|date_format:Y-m|before_or_equal:'.now()->format('Y-m'),
            'achievement' => 'required|string|max:3000', 'priority' => 'required|string|max:3000', 'next_task' => 'required|string|max:3000', 'review_on' => 'required|date_format:Y-m-d']);
        DB::transaction(function () use ($d, $enrollment, $r, $record) {
            Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $report = AcademicReport::firstOrNew(['enrollment_id' => $enrollment->id, 'month' => $d['month'].'-01']);
            if ($report->approved_at) throw ValidationException::withMessages(['month' => __('academics.immutable')]);
            $report->fill($d + ['created_by' => $r->user()->id, 'snapshot' => $record->snapshot($enrollment, $d['month'])]);
            $report->month = $d['month'].'-01'; $report->save();
        }); return back();
    }

    public function approve(Request $r, AcademicReport $report, AcademicAccess $access, AcademicRecord $record)
    {
        abort_unless($access->manage($r->user(), $report->enrollment), 403);
        DB::transaction(function () use ($r, $report, $record) {
            $locked = AcademicReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($locked->approved_at) return;
            $locked->update(['snapshot' => $record->snapshot($locked->enrollment, $locked->month->format('Y-m')),
                'approved_at' => now(), 'approved_by' => $r->user()->id]);
            activity('academics')->causedBy($r->user())->performedOn($locked)->log('report.approved');
        }); return back();
    }

    public function intervene(Request $r, Enrollment $enrollment, AcademicAccess $access)
    {
        abort_unless($access->manage($r->user(), $enrollment), 403);
        $d = $r->validate(['trigger' => 'required|in:absence,overdue,decline,manual', 'reason' => 'required|string|max:2000',
            'goal' => 'required|string|max:2000', 'action' => 'required|string|max:3000', 'review_on' => 'required|date_format:Y-m-d']);
        AcademicIntervention::create($d + ['enrollment_id' => $enrollment->id, 'status' => 'active', 'updated_by' => $r->user()->id]); return back();
    }

    public function intervention(Request $r, AcademicIntervention $intervention, AcademicAccess $access)
    {
        abort_unless($access->manage($r->user(), $intervention->enrollment), 403);
        $d = $r->validate(['status' => 'required|in:active,resolved', 'goal' => 'required|string|max:2000', 'action' => 'required|string|max:3000',
            'review_on' => 'required|date_format:Y-m-d', 'outcome' => 'nullable|required_if:status,resolved|string|max:3000']);
        DB::transaction(function()use($intervention,$d,$r){$locked=AcademicIntervention::whereKey($intervention->id)->lockForUpdate()->firstOrFail();
            if($locked->status==='resolved') throw ValidationException::withMessages(['status'=>__('academics.immutable')]);
            $locked->update($d+['updated_by'=>$r->user()->id]);
        });return back();
    }
}
