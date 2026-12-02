<?php

namespace App\Http\Controllers;

use App\Models\{ClassSession, MakeupRequest, TeacherAvailability, User};
use App\Services\{AcademicScheduling, LearningAccess};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate};
use Inertia\Inertia;

class AcademicScheduleController extends Controller
{
    public function index(Request $r)
    {
        $u=$r->user();$staff=$u->staffCan('teaching.manage');
        $q=ClassSession::with('cohort.program:id,title','cohort.teacher:id,name','substituteTeacher:id,name');
        if(!$staff) {
            if($u->hasRole('teacher')) $q->where(fn($q)=>$q->where('substitute_teacher_id',$u->id)->orWhereHas('cohort',fn($c)=>$c->where('teacher_id',$u->id)));
            else { $ids=$u->hasRole('guardian')?$u->children()->pluck('id'):[$u->id]; $q->where(fn($q)=>$q->whereHas('cohort.enrollments',fn($e)=>$e->whereIn('student_id',$ids)->whereIn('status',['active','completed']))->orWhereIn('id',MakeupRequest::whereIn('student_id',$ids)->where('status','approved')->select('replacement_session_id'))); }
        }
        $q->whereBetween('starts_at',[now()->subDays(30),now()->addDays(90)])->orderBy('starts_at');
        $teacherIds=$staff?User::role('teacher')->where('status','approved')->pluck('id'):($u->hasRole('teacher')?collect([$u->id]):collect());
        $requests=MakeupRequest::with('session.cohort:id,name');
        if(!$staff) { if($u->hasRole('teacher')) $requests->whereHas('session.cohort',fn($c)=>$c->where('teacher_id',$u->id)); else $requests->whereIn('student_id',$u->hasRole('guardian')?$u->children()->pluck('id'):[$u->id]); }
        $children=$u->hasRole('guardian')?$u->children()->get():collect();
        return Inertia::render('Academics/Schedule',['staff'=>$staff,'teacher'=>$u->hasRole('teacher'),
             'sessions'=>$q->paginate(30)->through(function($s)use($u,$children){
                $access=app(LearningAccess::class);
                $child=$children->first(fn($child)=>$access->canJoin($child,$s));
                $allowed=$u->can('update',$s) || $access->canJoin($u,$s) || $child;
                return ['id'=>$s->id,'cohort'=>$s->cohort->name,'program'=>$s->cohort->program->title,'starts_at'=>$s->starts_at->toIso8601String(),
                    'ends_at'=>$s->ends_at->toIso8601String(),'status'=>$s->status,'teacher'=>$s->cohort->teacher?->name,'substitute'=>$s->substituteTeacher?->name,'substitute_teacher_id'=>$s->substitute_teacher_id,
                    'actual_started_at'=>$s->actual_started_at,'actual_ended_at'=>$s->actual_ended_at,
                    'join_url'=>$allowed && app(\App\Services\TeachingService::class)->joinable($s)?'/sessions/'.$s->id.'/join'.($child?'?student_id='.$child->id:''):null];
            }),
            'teachers'=>User::whereIn('id',$teacherIds)->get(['id','name']), 'availability'=>TeacherAvailability::whereIn('teacher_id',$teacherIds)->get(),
            'requests'=>$requests->latest()->limit(50)->get()->map(fn($m)=>$m->only(['id','class_session_id','student_id','reason','status','decision','replacement_session_id'])+['cohort'=>$m->session->cohort->name]),
            'children'=>$u->hasRole('guardian')?$u->children()->get(['id','name']):[]]);
    }

    public function availability(Request $r)
    {
        abort_unless($r->user()->staffCan('teaching.manage') || $r->user()->hasRole('teacher'),403);
        $d=$r->validate(['teacher_id'=>'required|integer','slots'=>'present|array|list|max:28','slots.*'=>'array:weekday,timezone,starts_at,ends_at',
            'slots.*.weekday'=>'required|integer|between:1,7','slots.*.timezone'=>'required|timezone','slots.*.starts_at'=>'required|date_format:H:i',
            'slots.*.ends_at'=>'required|date_format:H:i|after:slots.*.starts_at']);
        abort_unless($r->user()->staffCan('teaching.manage') || $r->user()->id===(int)$d['teacher_id'],403);
        $teacher=User::role('teacher')->where('status','approved')->findOrFail($d['teacher_id']);
        DB::transaction(function()use($d,$teacher){User::whereKey($teacher->id)->lockForUpdate()->firstOrFail();TeacherAvailability::where('teacher_id',$teacher->id)->delete();foreach($d['slots'] as $slot) TeacherAvailability::create($slot+['teacher_id'=>$teacher->id]);});return back();
    }

    public function staffing(Request $r, ClassSession $session, AcademicScheduling $scheduling)
    {
        abort_unless($r->user()->staffCan('teaching.manage'),403);
        $d=$r->validate(['substitute_teacher_id'=>'nullable|integer','staffing_reason'=>'required|string|max:2000']);
        if($d['substitute_teacher_id'] ?? null) User::role('teacher')->where('status','approved')->findOrFail($d['substitute_teacher_id']);
        $scheduling->reschedule($session,$d);activity('academics')->causedBy($r->user())->performedOn($session)->withProperties($d)->log('session.staffed');return back();
    }

    public function actual(Request $r, ClassSession $session)
    {
        Gate::authorize('update',$session);
        $d=$r->validate(['actual_started_at'=>'required|date|before_or_equal:now','actual_ended_at'=>'required|date|after:actual_started_at|before_or_equal:now']);
        abort_if(\Carbon\Carbon::parse($d['actual_started_at'])->diffInHours(\Carbon\Carbon::parse($d['actual_ended_at']))>12,422);
        abort_if($session->status==='cancelled' || !\Carbon\Carbon::parse($d['actual_started_at'])->betweenIncluded($session->starts_at->copy()->subHours(12),$session->ends_at->copy()->addHours(12))
            || !\Carbon\Carbon::parse($d['actual_ended_at'])->betweenIncluded($session->starts_at->copy()->subHours(12),$session->ends_at->copy()->addHours(12)),422);
        $d=array_map(fn($v)=>\Carbon\Carbon::parse($v)->utc(),$d);$session->forceFill($d)->save();activity('academics')->causedBy($r->user())->performedOn($session)->log('session.actual_time');return back();
    }

    public function requestMakeup(Request $r, ClassSession $session, LearningAccess $access)
    {
        $d=$r->validate(['student_id'=>'nullable|integer','reason'=>'required|string|max:3000']);
        $student=$access->student($r->user(),$d['student_id'] ?? null);
        abort_unless($session->cohort->enrollments()->where('student_id',$student->id)->whereIn('status',['active','completed'])->exists(),403);
        MakeupRequest::firstOrCreate(['class_session_id'=>$session->id,'student_id'=>$student->id],['requested_by'=>$r->user()->id,'reason'=>$d['reason']]);return back();
    }

    public function decide(Request $r, MakeupRequest $makeup, AcademicScheduling $scheduling)
    {
        abort_unless($r->user()->staffCan('teaching.manage'),403);
        $d=$r->validate(['status'=>'required|in:approved,rejected','decision'=>'required|string|max:3000','replacement_session_id'=>'nullable|required_if:status,approved|integer']);
        DB::transaction(function()use($d,$makeup,$r){
            $m=MakeupRequest::whereKey($makeup->id)->lockForUpdate()->firstOrFail();abort_if($m->status!=='pending',409);
            if($d['status']==='approved') abort_unless(ClassSession::whereKey($d['replacement_session_id'])->where('cohort_id',$m->session->cohort_id)->where('id','!=',$m->class_session_id)->whereIn('status',['scheduled','live'])->where('starts_at','>',now())->exists(),422);
            $m->update($d+['reviewed_by'=>$r->user()->id]);activity('academics')->causedBy($r->user())->performedOn($m)->log('makeup.reviewed');
        });return back();
    }

    public function createReplacement(Request $r, MakeupRequest $makeup, AcademicScheduling $scheduling)
    {
        abort_unless($r->user()->staffCan('teaching.manage'),403);
        $d=$r->validate(['starts_at'=>'required|date|after:now','ends_at'=>'required|date|after:starts_at','substitute_teacher_id'=>'nullable|integer','decision'=>'required|string|max:3000']);
        DB::transaction(function()use($r,$d,$makeup,$scheduling){
            $m=MakeupRequest::whereKey($makeup->id)->lockForUpdate()->firstOrFail();abort_if($m->status!=='pending',409);
            $cohort=\App\Models\Cohort::whereKey($m->session->cohort_id)->lockForUpdate()->firstOrFail();
            $teacherId=$d['substitute_teacher_id'] ?? $cohort->teacher_id;
            abort_unless($teacherId,422);User::role('teacher')->where('status','approved')->whereKey($teacherId)->lockForUpdate()->firstOrFail();
            $start=\Carbon\Carbon::parse($d['starts_at'])->utc();$end=\Carbon\Carbon::parse($d['ends_at'])->utc();abort_if($start->diffInHours($end)>4,422);
            $scheduling->check($teacherId,$start,$end);
            $s=$cohort->sessions()->create(['number'=>1+(int)$cohort->sessions()->max('number'),'starts_at'=>$start,'ends_at'=>$end]);
            $s->forceFill(['substitute_teacher_id'=>$d['substitute_teacher_id'] ?? null,'staffing_reason'=>$d['decision']])->save();
            $m->update(['status'=>'approved','decision'=>$d['decision'],'replacement_session_id'=>$s->id,'reviewed_by'=>$r->user()->id]);
            activity('academics')->causedBy($r->user())->performedOn($m)->withProperties(['replacement_session_id'=>$s->id])->log('makeup.created');
        });return back();
    }
}
