<?php

namespace App\Http\Controllers;

use App\Models\{AcademicIntervention, AcademicReport, AcademicSkill, ClassSession, Enrollment, Exam, Program, Setting, TeachingObservation, User};
use App\Services\{AcademicAccess, AcademicWarnings, CertificateReadiness, LearningAccess};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AcademicOperationsController extends Controller
{
    public function index(Request $r, AcademicAccess $access, AcademicWarnings $warnings)
    {
        $staff=$r->user()->staffCan('teaching.manage');abort_unless($staff || $r->user()->hasRole('teacher'),403);
        $d=$r->validate(['month'=>'nullable|date_format:Y-m']);$month=$d['month'] ?? now()->format('Y-m');
        $from=\Carbon\Carbon::parse($month.'-01','UTC');$until=$from->copy()->addMonth();
        $seats=$access->enrollments($r->user());$ids=(clone $seats)->pluck('id');$cohorts=(clone $seats)->pluck('cohort_id')->unique();
        $sessions=ClassSession::whereIn('cohort_id',$cohorts)->whereBetween('starts_at',[$from,$until->copy()->subSecond()])->with('cohort.teacher:id,name')->get();
        $teachers=User::role('teacher')->where('status','approved')->when(!$staff,fn($q)=>$q->whereKey($r->user()->id))->get(['id','name']);
        $finance=$r->user()->staffCan('payments.manage');$rates=$finance?DB::table('teacher_rates')->pluck('hourly_cents','teacher_id'):collect();
        $loads=$teachers->map(function($t)use($sessions,$rates,$finance){
            $own=$sessions->filter(fn($s)=>($s->substitute_teacher_id ?? $s->cohort->teacher_id)===$t->id);
            $actual=$own->sum(fn($s)=>$s->actual_started_at && $s->actual_ended_at ? max(0,$s->actual_started_at->diffInMinutes($s->actual_ended_at)):0);
            $data=['id'=>$t->id,'name'=>$t->name,'sessions'=>$own->where('status','!=','cancelled')->count(),'actual_minutes'=>round($actual),
                'unreported_sessions'=>$own->where('status','done')->filter(fn($s)=>!$s->actual_started_at || !$s->actual_ended_at)->count()];
            if($finance) $data+=['hourly_cents'=>$rates[$t->id] ?? null,'estimated_cost_cents'=>isset($rates[$t->id])?(int)round($actual*$rates[$t->id]/60):null];
            return $data;
        });
        $submitted=DB::table('submissions')->join('assignments','assignments.id','=','submissions.assignment_id')->whereIn('assignments.cohort_id',$cohorts)->whereBetween('submissions.created_at',[$from,$until]);
        $turnaround=(clone $submitted)->whereNotNull('submissions.reviewed_at')->get(['submissions.created_at','submissions.reviewed_at'])->map(fn($s)=>\Carbon\Carbon::parse($s->created_at)->diffInHours(\Carbon\Carbon::parse($s->reviewed_at)));
        return Inertia::render('Academics/Operations',['staff'=>$staff,'finance'=>$finance,'canProviders'=>$r->user()->hasAnyRole(['admin','super_admin']) && $r->user()->staffCan('settings.manage'),'canCertificates'=>$r->user()->hasAnyRole(['admin','super_admin']) && $r->user()->staffCan('certificates.manage'),'month'=>$month,'teachers'=>$loads,
            'metrics'=>['students'=>(clone $seats)->where('status','active')->distinct('student_id')->count('student_id'),
                'approved_reports'=>AcademicReport::whereIn('enrollment_id',$ids)->where('month',$month.'-01')->whereNotNull('approved_at')->count(),
                'draft_reports'=>AcademicReport::whereIn('enrollment_id',$ids)->where('month',$month.'-01')->whereNull('approved_at')->count(),
                'missing_reports'=>max(0,(clone $seats)->where('status','active')->count()-AcademicReport::whereIn('enrollment_id',$ids)->where('month',$month.'-01')->count()),
                'interventions'=>AcademicIntervention::whereIn('enrollment_id',$ids)->where('status','!=','resolved')->count(),
                'awaiting_review'=>(clone $submitted)->where('submissions.status','submitted')->count(),'review_hours'=>$turnaround->isEmpty()?null:round($turnaround->avg(),1)],
            'observations'=>TeachingObservation::whereHas('session',fn($q)=>$q->whereIn('cohort_id',$cohorts))->latest()->limit(30)->get(),
            'sessions'=>$sessions->map(fn($s)=>['id'=>$s->id,'name'=>$s->cohort->name.' / '.$s->starts_at->toDateString()]),
            'settings'=>$staff?$warnings->settings():null]);
    }

    public function settings(Request $r)
    {
        abort_unless($r->user()->staffCan('teaching.manage') && $r->user()->hasAnyRole(['admin','super_admin']),403);
        $d=$r->validate(['absence_threshold'=>'required|integer|between:1,30','overdue_threshold'=>'required|integer|between:1,30',
            'decline_threshold'=>'required|integer|between:1,3','alert_window_days'=>'required|integer|between:7,180']);
        Setting::updateOrCreate(['key'=>'academic_alerts'],['value'=>$d]);return back();
    }

    public function scan(Request $r, AcademicWarnings $warnings)
    {
        abort_unless($r->user()->staffCan('teaching.manage'),403);$warnings->scan();return back();
    }

    public function observe(Request $r, ClassSession $session)
    {
        abort_unless($r->user()->staffCan('teaching.manage'),403);
        abort_if(in_array($r->user()->id,[$session->cohort->teacher_id,$session->substitute_teacher_id],true),403);
        $criteria=['accuracy','goal','time','practice','feedback','respect','adaptation','privacy'];
        $rules=['ratings'=>'required|array:'.implode(',',$criteria),'evidence'=>'required|string|max:4000','action'=>'required|string|max:3000','review_on'=>'required|date_format:Y-m-d'];
        foreach($criteria as $key) $rules['ratings.'.$key]='required|integer|between:1,4';
        $d=$r->validate($rules);TeachingObservation::create($d+['class_session_id'=>$session->id,'observer_id'=>$r->user()->id]);return back();
    }

    public function rate(Request $r)
    {
        abort_unless($r->user()->staffCan('payments.manage'),403);
        $d=$r->validate(['teacher_id'=>'required|integer','hourly_cents'=>'required|integer|between:0,1000000']);
        User::role('teacher')->where('status','approved')->findOrFail($d['teacher_id']);
        DB::table('teacher_rates')->updateOrInsert(['teacher_id'=>$d['teacher_id']],['hourly_cents'=>$d['hourly_cents'],'approved_by'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        activity('academics')->causedBy($r->user())->withProperties($d)->log('teacher.rate_approved');return back();
    }

    public function certificates(Request $r, CertificateReadiness $readiness)
    {
        abort_unless($r->user()->hasAnyRole(['admin','super_admin']) && $r->user()->staffCan('certificates.manage'),403);
        $programs=Program::orderBy('id')->get(['id','title','extras','state','content']);
        $program=$r->integer('program_id') ? $programs->firstWhere('id',$r->integer('program_id')) : $programs->first();
        abort_if($r->filled('program_id') && !$program,404);
        $candidateSeats=Enrollment::whereIn('status',['active','completed'])->when($program,fn($q)=>$q->whereHas('cohort',fn($c)=>$c->where('program_id',$program->id)),fn($q)=>$q->whereRaw('1=0'));
        $seats=User::role('student')->whereIn('id',$candidateSeats->select('student_id'))->orderBy('name')->paginate(25);
        return Inertia::render('Academics/Certificates',['programs'=>$programs->map(fn($p)=>['id'=>$p->id,'title'=>$p->title]),'programId'=>$program?->id,
            'criteria'=>$program?->extras['academic_certificate'] ?? [],'students'=>$seats->through(fn($student)=>['id'=>$student->id,'name'=>$student->name,'missing'=>$readiness->missing($program,$student)]),
            'exams'=>$program?Exam::whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->get(['id','title']):[],
            'skills'=>$program?AcademicSkill::where('program_id',$program->id)->where('active',true)->get(['id','name']):[]]);
    }

    public function criteria(Request $r, Program $program)
    {
        abort_unless($r->user()->hasAnyRole(['admin','super_admin']) && $r->user()->staffCan('certificates.manage'),403);
        $d=$r->validate(['attendance_percent'=>'nullable|integer|between:0,100','exam_ids'=>'present|array|list|max:100','exam_ids.*'=>'integer|distinct',
            'exam_percent'=>'required|integer|between:1,100','skill_ids'=>'present|array|list|max:100','skill_ids.*'=>'integer|distinct','skill_level'=>'required|integer|between:1,4']);
        abort_unless(Exam::whereIn('id',$d['exam_ids'])->whereHas('cohort',fn($q)=>$q->where('program_id',$program->id))->count()===count($d['exam_ids']),422);
        abort_unless(AcademicSkill::whereIn('id',$d['skill_ids'])->where('program_id',$program->id)->count()===count($d['skill_ids']),422);
        $extras=$program->extras ?? [];$extras['academic_certificate']=$d;$program->extras=$extras;$program->save();return back();
    }

    public function providers(Request $r)
    {
        abort_unless($r->user()->hasAnyRole(['admin','super_admin']) && $r->user()->staffCan('settings.manage'),403);
        $zoom=config('meetings.providers.zoom');$missing=[];foreach(['account_id','client_id','client_secret','host_id','secret'] as $key) if(empty($zoom[$key])) $missing[]=$key;
        return Inertia::render('Academics/Providers',['meetings'=>['provider'=>config('meetings.default'),'zoom_enabled'=>(bool)($zoom['enabled'] ?? false),'missing_fields'=>$missing],
            'mail'=>['transport'=>config('mail.default'),'configured'=>filled(config('mail.from.address')) && !in_array(config('mail.default'),['log','array'])],
            'payments'=>['fake'=>(bool)config('payments.gateways.fake.enabled'),'configured_gateways'=>array_values(array_diff(app(\App\Payments\PaymentManager::class)->available(),['fake']))],
            'notice'=>__('academics.provider_notice')]);
    }
}
