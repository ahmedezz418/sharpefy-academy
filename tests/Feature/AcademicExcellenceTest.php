<?php

namespace Tests\Feature;

use App\Models\{AcademicIntervention, AcademicReport, AcademicSkill, ClassSession, Enrollment, Exam, ExamAttempt, ExamSitting, LessonGate, SkillObservation, TeacherAvailability};
use App\Services\{AcademicRecord, AcademicScheduling, AcademicWarnings, CertificateReadiness, ContentService, ExamService, LessonProgression};
use Illuminate\Support\Facades\DB;
use Tests\TeachingCase;

class AcademicExcellenceTest extends TeachingCase
{
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }
    private function seat(): Enrollment { return Enrollment::where('student_id',$this->student->id)->firstOrFail(); }
    private function url(): string { return '/academics/enrollments/'.$this->seat()->id; }
    private function skill(): AcademicSkill { return AcademicSkill::create(['program_id'=>$this->program->id,'name'=>'Reading fluency']); }
    private function exam(array $extra=[]): Exam
    {
        return Exam::create($extra+['cohort_id'=>$this->cohort->id,'created_by'=>$this->teacher->id,'title'=>'Assessment','status'=>'open',
            'questions'=>app(ExamService::class)->questions([['prompt'=>'One','options'=>['A','B'],'correct_index'=>0,'points'=>2],['prompt'=>'Two','options'=>['C','D'],'correct_index'=>1,'points'=>3]])]);
    }
    private function answers(ExamSitting $s): array { return collect($s->questions)->mapWithKeys(fn($q)=>[$q['id']=>$q['correct_option_id']])->all(); }

    public function test_dossier_is_scoped_and_observations_cannot_use_a_foreign_program_skill(): void
    {
        $skill=$this->skill();
        $d=['academic_skill_id'=>$skill->id,'phase'=>'baseline','level'=>2,'evidence'=>'Needs a reminder on long vowels','observed_on'=>today()->toDateString()];
        $this->actingAs($this->teacher)->post($this->url().'/observe',$d)->assertSessionHasNoErrors();
        $guardian=$this->account('guardian');$this->student->update(['guardian_id'=>$guardian->id]);
        foreach([$this->student,$guardian,$this->teacher,$this->account('admin')] as $u) $this->actingAs($u)->get($this->url())->assertOk()->assertInertia(fn($p)=>$p->has('record.skills',1));
        foreach([$this->account('student'),$this->account('guardian'),$this->account('teacher')] as $u) $this->actingAs($u)->get($this->url())->assertForbidden();
        $other=$this->program->replicate()->fill(['code'=>'OTHER','slug'=>'other']);$other->save();$foreign=AcademicSkill::create(['program_id'=>$other->id,'name'=>'Other']);
        $d['academic_skill_id']=$foreign->id;$this->actingAs($this->teacher)->postJson($this->url().'/observe',$d)->assertUnprocessable();
        $this->assertSame(1,SkillObservation::count());
        $this->actingAs($this->student)->post($this->url().'/observe',$d)->assertForbidden();
    }

    public function test_approved_monthly_report_is_private_immutable_and_a_real_pdf(): void
    {
        $d=['month'=>now()->format('Y-m'),'achievement'=>'Reads a short passage independently','priority'=>'Long vowels','next_task'=>'Read three sentences daily','review_on'=>now()->addWeek()->toDateString()];
        $this->actingAs($this->teacher)->post($this->url().'/report',$d)->assertSessionHasNoErrors();
        $report=AcademicReport::firstOrFail();
        $this->actingAs($this->student)->get($this->url())->assertInertia(fn($p)=>$p->has('reports',0));
        $this->get('/academics/reports/'.$report->id.'/pdf')->assertForbidden();
        $this->actingAs($this->teacher)->post('/academics/reports/'.$report->id.'/approve')->assertRedirect();
        $snapshot=$report->fresh()->snapshot;
        $this->student->update(['name'=>'New profile name']);
        $this->post($this->url().'/report',$d)->assertSessionHasErrors('month');
        $this->assertSame($snapshot,$report->fresh()->snapshot);
        $this->actingAs($this->student)->get('/academics/reports/'.$report->id.'/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-', $this->get('/academics/reports/'.$report->id.'/pdf')->getContent());
        $this->actingAs($this->account('student'))->get('/academics/reports/'.$report->id.'/pdf')->assertForbidden();
    }

    public function test_learning_plan_and_intervention_are_staff_authored_and_require_a_resolution_outcome(): void
    {
        $plan=['starting_level'=>'Beginning','baseline'=>'Reads letters','goal'=>'Read connected words','homework'=>'Five words daily','review_on'=>now()->addWeek()->toDateString()];
        $this->actingAs($this->teacher)->post($this->url().'/plan',$plan)->assertSessionHasNoErrors();
        $this->actingAs($this->student)->post($this->url().'/plan',$plan)->assertForbidden();
        $this->actingAs($this->teacher)->post($this->url().'/intervene',['trigger'=>'manual','reason'=>'Needs more practice','goal'=>'Read words','action'=>'Practice daily','review_on'=>today()->toDateString()])->assertSessionHasNoErrors();
        $i=AcademicIntervention::firstOrFail();$d=['status'=>'resolved','goal'=>'Read words','action'=>'Practice daily','review_on'=>today()->toDateString()];
        $this->postJson('/academics/interventions/'.$i->id,$d)->assertUnprocessable();
        $this->post('/academics/interventions/'.$i->id,$d+['outcome'=>'Now reads three words independently'])->assertSessionHasNoErrors();
        $this->assertSame('resolved',$i->fresh()->status);
    }

    public function test_warning_scan_deduplicates_and_never_exposes_interventions_to_the_family(): void
    {
        foreach(range(1,3) as $n){$s=$this->cohort->sessions()->create(['number'=>$n,'starts_at'=>now()->subDays($n)->startOfHour(),'ends_at'=>now()->subDays($n)->startOfHour()->addMinutes(30)]);DB::table('attendances')->insert(['class_session_id'=>$s->id,'student_id'=>$this->student->id,'status'=>'absent','manual'=>true,'created_at'=>now(),'updated_at'=>now()]);}
        $this->assertSame(1,app(AcademicWarnings::class)->scan());$this->assertSame(0,app(AcademicWarnings::class)->scan());
        $this->actingAs($this->student)->get($this->url())->assertInertia(fn($p)=>$p->has('interventions',0)->where('canManage',false));
        $this->post('/academic-operations/scan')->assertForbidden();
    }

    public function test_exam_timer_uses_saved_answers_on_expiry_and_saves_are_versioned(): void
    {
        $exam=$this->exam(['duration_minutes'=>1,'pass_percent'=>60]);$service=app(ExamService::class);$s=$service->start($exam,$this->student);
        $answers=$this->answers($s);$partial=array_slice($answers,0,1,true);
        $this->actingAs($this->student)->putJson('/exams/'.$exam->id.'/answers',['sitting_id'=>$s->id,'answers'=>$partial,'revision'=>0])->assertOk()->assertJsonPath('revision',1);
        $this->putJson('/exams/'.$exam->id.'/answers',['sitting_id'=>$s->id,'answers'=>$answers,'revision'=>0])->assertConflict();
        $this->travel(61)->seconds();
        $attempt=$service->submit($exam,$this->student,$answers,$s->id);
        $this->assertSame(2,$attempt->score);$this->assertFalse($attempt->passed);$this->assertSame(5,$attempt->max_score);
        $this->assertSame($attempt->id,$service->submit($exam,$this->student,$answers,$s->id)->id);
    }

    public function test_retake_needs_teacher_permission_and_preserves_both_attempts(): void
    {
        $exam=$this->exam();$service=app(ExamService::class);$s=$service->start($exam,$this->student);$first=$service->submit($exam,$this->student,$this->answers($s),$s->id);
        $this->actingAs($this->student)->post('/exams/'.$exam->id.'/start')->assertForbidden();
        $this->actingAs($this->teacher)->post('/teaching/exams/'.$exam->id.'/retake',['student_id'=>$this->student->id,'reason'=>'Reassessment after practice'])->assertSessionHasNoErrors();
        $second=$service->start($exam,$this->student);$this->assertSame(2,$second->attempt_number);
        $service->submit($exam,$this->student,$this->answers($second),$second->id);
        $this->assertSame(2,ExamAttempt::count());$this->assertSame(5,$first->fresh()->score);
        $this->actingAs($this->account('teacher'))->post('/teaching/exams/'.$exam->id.'/retake',['student_id'=>$this->student->id,'reason'=>'Unauthorized'])->assertForbidden();
    }

    public function test_question_bank_and_drawn_sitting_keep_answer_keys_private(): void
    {
        $d=['cohort_id'=>$this->cohort->id,'title'=>'Bank','difficulty'=>'easy','questions'=>[['prompt'=>'Bank question','options'=>['A','B'],'correct_index'=>0,'points'=>1]]];
        $this->actingAs($this->teacher)->post('/teaching/question-bank',$d)->assertSessionHasNoErrors();
        $this->actingAs($this->student)->get('/teaching/question-bank')->assertForbidden();
        $exam=$this->exam(['draw_count'=>1,'shuffle_options'=>true,'duration_minutes'=>5]);
        $this->get('/exams/'.$exam->id)->assertInertia(fn($p)=>$p->has('questions',0));
        $this->post('/exams/'.$exam->id.'/start')->assertRedirect();
        $this->get('/exams/'.$exam->id)->assertInertia(fn($p)=>$p->has('questions',1)->missing('questions.0.correct_option_id')->missing('sitting.questions'));
    }

    public function test_lesson_gates_protect_content_progress_and_file_policy_until_requirements_are_met(): void
    {
        $first=$this->lesson();$second=$this->lesson(['titles'=>['ar'=>'Next lesson'],'body'=>'<p>LOCKED SECRET BODY</p>']);
        app(LessonProgression::class)->save($second,['requirements'=>['lesson_keys'=>['lesson-'.$first->id]]]);
        $rows=collect(app(ContentService::class)->rows($this->program,$this->student));
        $this->assertSame('',$rows->firstWhere('id',$second->id)['body']);$this->assertFalse($this->student->can('view',$second));
        $this->actingAs($this->student)->post('/learning/'.$this->program->id.'/progress',['key'=>'lesson-'.$second->id,'done'=>true])->assertForbidden();
        app(ContentService::class)->progress($this->program,$this->student,'lesson-'.$first->id,true);
        $this->assertTrue($this->student->can('view',$second));
        $this->assertStringContainsString('LOCKED SECRET BODY',collect(app(ContentService::class)->rows($this->program,$this->student))->firstWhere('id',$second->id)['body']);
        $this->actingAs($this->teacher)->putJson('/academics/paths/'.$this->program->id.'/lessons/'.$first->id,['requirements'=>['lesson_keys'=>['lesson-'.$second->id]]])->assertUnprocessable();
    }

    public function test_schedule_conflicts_availability_and_substitute_permissions_are_enforced(): void
    {
        $a=$this->cohort->sessions()->create(['number'=>1,'starts_at'=>now()->addDay()->startOfHour(),'ends_at'=>now()->addDay()->startOfHour()->addHour()]);
        $b=$this->cohort->sessions()->create(['number'=>2,'starts_at'=>now()->addDays(2)->startOfHour(),'ends_at'=>now()->addDays(2)->startOfHour()->addHour()]);
        $this->actingAs($this->teacher)->postJson('/teaching/sessions/'.$b->id.'/schedule',['starts_at'=>$a->starts_at->toIso8601String(),'ends_at'=>$a->ends_at->toIso8601String(),'status'=>'scheduled'])->assertUnprocessable();
        $sub=$this->account('teacher');$admin=$this->account('admin');
        $this->actingAs($admin)->post('/academic-schedule/'.$a->id.'/staffing',['substitute_teacher_id'=>$sub->id,'staffing_reason'=>'Teacher absence'])->assertSessionHasNoErrors();
        $this->assertTrue($sub->can('update',$a->fresh()));
        $this->actingAs($this->student)->post('/academic-schedule/'.$b->id.'/staffing',['substitute_teacher_id'=>$sub->id,'staffing_reason'=>'No'])->assertForbidden();
        TeacherAvailability::create(['teacher_id'=>$this->teacher->id,'weekday'=>1,'timezone'=>'UTC','starts_at'=>'00:00','ends_at'=>'00:01']);
        $this->actingAs($this->teacher)->postJson('/teaching/sessions/'.$b->id.'/schedule',['starts_at'=>$b->starts_at->toIso8601String(),'ends_at'=>$b->ends_at->toIso8601String(),'status'=>'scheduled'])->assertUnprocessable();
    }

    public function test_makeup_decision_requires_admin_and_another_session_in_the_same_cohort(): void
    {
        $a=$this->cohort->sessions()->create(['number'=>1,'starts_at'=>now()->subDay(),'ends_at'=>now()->subDay()->addHour()]);
        $b=$this->cohort->sessions()->create(['number'=>2,'starts_at'=>now()->addDay(),'ends_at'=>now()->addDay()->addHour()]);
        $this->actingAs($this->student)->post('/academic-schedule/'.$a->id.'/makeup',['reason'=>'Connection failure'])->assertSessionHasNoErrors();
        $m=\App\Models\MakeupRequest::firstOrFail();$d=['status'=>'approved','decision'=>'Approved under the published policy','replacement_session_id'=>$b->id];
        $this->post('/academic-schedule/makeup/'.$m->id.'/decision',$d)->assertForbidden();
        $this->actingAs($this->account('admin'))->post('/academic-schedule/makeup/'.$m->id.'/decision',$d)->assertSessionHasNoErrors();
        $this->assertSame('approved',$m->fresh()->status);
    }

    public function test_operational_finances_are_not_exposed_to_teachers_and_self_supervision_is_denied(): void
    {
        $this->actingAs($this->teacher)->get('/academic-operations')->assertOk()->assertInertia(fn($p)=>$p->where('finance',false)->missing('teachers.0.hourly_cents'));
        $this->post('/academic-operations/rates',['teacher_id'=>$this->teacher->id,'hourly_cents'=>3000])->assertForbidden();
        $this->actingAs($this->account('admin'))->post('/academic-operations/rates',['teacher_id'=>$this->teacher->id,'hourly_cents'=>3000])->assertSessionHasNoErrors();
        $this->get('/academic-operations')->assertInertia(fn($p)=>$p->where('finance',true)->where('teachers.0.hourly_cents',3000));
    }

    public function test_admin_can_create_a_makeup_and_completed_access_is_limited_to_the_approved_session(): void
    {
        $original=$this->cohort->sessions()->create(['number'=>1,'starts_at'=>now()->subDay(),'ends_at'=>now()->subDay()->addHour()]);
        $this->actingAs($this->student)->post('/academic-schedule/'.$original->id.'/makeup',['reason'=>'Connection failure'])->assertSessionHasNoErrors();
        $m=\App\Models\MakeupRequest::firstOrFail();
        $d=['starts_at'=>now()->addDay()->startOfHour()->toIso8601String(),'ends_at'=>now()->addDay()->startOfHour()->addHour()->toIso8601String(),'decision'=>'An additional group session'];
        $endpoint='/academic-schedule/makeup/'.$m->id.'/replacement';
        $this->actingAs($this->teacher)->post($endpoint,$d)->assertForbidden();
        $this->actingAs($this->account('admin'))->post($endpoint,$d)->assertSessionHasNoErrors();
        $replacement=ClassSession::findOrFail($m->fresh()->replacement_session_id);
        $this->assertSame(2,$replacement->number);
        $this->assertSame($this->cohort->id,$replacement->cohort_id);
        $this->post($endpoint,$d)->assertConflict();
        $this->seat()->update(['status'=>'completed']);$this->cohort->update(['status'=>'closed']);
        $access=app(\App\Services\LearningAccess::class);
        $this->assertTrue($access->canJoin($this->student,$replacement));
        $this->assertFalse($access->canJoin($this->student,$original));
        $this->assertFalse($access->canJoin($this->account('student'),$replacement));
        $this->actingAs($this->student)->get('/sessions/'.$replacement->id.'/join')->assertForbidden();
        $this->travelTo($replacement->starts_at->copy()->subMinutes(5));
        $replacement->update(['join_url'=>'https://example.test/makeup']);
        $this->get('/sessions/'.$replacement->id.'/join')->assertRedirect('https://example.test/makeup');
        $this->actingAs($this->teacher)->get('/teaching/sessions/'.$replacement->id)->assertOk()->assertInertia(fn($p)=>$p->has('students',1));
        $this->post('/teaching/sessions/'.$replacement->id.'/track',['student_id'=>$this->student->id,'attendance'=>'present','topic'=>'Practice','task'=>'Review','note'=>'Completed makeup','review_date'=>today()->toDateString()])->assertSessionHasNoErrors();
        $this->seat()->update(['status'=>'cancelled']);
        $this->actingAs($this->student)->get('/sessions/'.$replacement->id.'/join')->assertForbidden();
        $this->travelBack();
    }

    public function test_certificate_criteria_block_issuance_until_the_required_exam_and_skill_are_met(): void
    {
        $skill=$this->skill();$exam=$this->exam();$admin=$this->account('admin');
        $this->actingAs($admin)->put('/academic-certificates/'.$this->program->id.'/criteria',['attendance_percent'=>0,'exam_ids'=>[$exam->id],'exam_percent'=>60,'skill_ids'=>[$skill->id],'skill_level'=>3])->assertSessionHasNoErrors();
        $this->program->refresh();$this->seat()->update(['status'=>'completed']);
        $this->assertEqualsCanonicalizing(['exam','skill'],app(CertificateReadiness::class)->missing($this->program,$this->student));
        $this->post('/admin/certificates',['student_id'=>$this->student->id,'program_id'=>$this->program->id,'kind'=>'completion','attested'=>true])->assertSessionHasErrors('student_id');
        SkillObservation::create(['enrollment_id'=>$this->seat()->id,'academic_skill_id'=>$skill->id,'assessed_by'=>$this->teacher->id,'phase'=>'final','level'=>3,'evidence'=>'Reads independently','observed_on'=>today()]);
        // Existing completion status is kept; grade a completed record directly as an immutable historical attempt.
        ExamAttempt::create(['exam_id'=>$exam->id,'student_id'=>$this->student->id,'attempt_number'=>1,'score'=>5,'max_score'=>5,'review'=>[],'passed'=>true,'submitted_at'=>now()]);
        $this->assertSame([],app(CertificateReadiness::class)->missing($this->program,$this->student));
    }

    public function test_providers_page_is_admin_only_and_never_serializes_credentials(): void
    {
        config(['meetings.providers.zoom.client_secret'=>'PRIVATE-ZOOM-CREDENTIAL','payments.gateways.stripe.secret'=>'PRIVATE-PAYMENT-CREDENTIAL']);
        $this->actingAs($this->account('admin'))->get('/academic-providers')->assertOk()->assertDontSee('PRIVATE-ZOOM-CREDENTIAL')->assertDontSee('PRIVATE-PAYMENT-CREDENTIAL');
        $this->actingAs($this->teacher)->get('/academic-providers')->assertForbidden();
    }

    public function test_reordering_cannot_create_a_progression_cycle_and_linked_exam_cannot_start_early(): void
    {
        $first=$this->lesson();$second=$this->lesson();$progression=app(LessonProgression::class);
        $progression->save($second,['requirements'=>['lesson_keys'=>['lesson-'.$first->id]]]);
        $first->position=100;$first->save();$second->position=0;$second->save();
        $this->actingAs($this->teacher)->putJson('/academics/paths/'.$this->program->id.'/lessons/'.$first->id,['requirements'=>['lesson_keys'=>['lesson-'.$second->id]]])->assertUnprocessable();
        $exam=$this->exam();$second->exam_id=$exam->id;$second->save();
        $this->actingAs($this->student)->post('/exams/'.$exam->id.'/start')->assertForbidden();
        app(ContentService::class)->progress($this->program,$this->student,'lesson-'.$first->id,true);
        $this->post('/exams/'.$exam->id.'/start')->assertRedirect();
    }

    public function test_availability_accepts_exact_end_boundary_and_teacher_cannot_review_their_own_session(): void
    {
        $starts=now()->next('Monday')->setTime(9,0);$ends=$starts->copy()->addHour();
        TeacherAvailability::create(['teacher_id'=>$this->teacher->id,'weekday'=>1,'timezone'=>'UTC','starts_at'=>'09:00','ends_at'=>'10:00']);
        app(AcademicScheduling::class)->check($this->teacher->id,$starts,$ends);
        $session=$this->cohort->sessions()->create(['number'=>1,'starts_at'=>$starts,'ends_at'=>$ends]);
        $this->teacher->assignRole('admin');$this->teacher->unsetRelation('roles');
        $d=['ratings'=>array_fill_keys(['accuracy','goal','time','practice','feedback','respect','adaptation','privacy'],3),'evidence'=>'Observed specific examples','action'=>'Review pacing','review_on'=>now()->addWeek()->toDateString()];
        $this->actingAs($this->teacher)->post('/academic-operations/sessions/'.$session->id.'/observation',$d)->assertForbidden();
        $this->actingAs($this->account('admin'))->post('/academic-operations/sessions/'.$session->id.'/observation',$d)->assertSessionHasNoErrors();
    }

    public function test_a_quiz_lesson_only_completes_after_passing_and_gated_previews_are_never_public(): void
    {
        $exam=$this->exam();$lesson=$this->lesson();$lesson->forceFill(['kind'=>'quiz','exam_id'=>$exam->id])->save();
        $this->actingAs($this->student)->post('/learning/'.$this->program->id.'/progress',['key'=>'lesson-'.$lesson->id,'done'=>true])->assertForbidden();
        $service=app(ExamService::class);$s=$service->start($exam,$this->student);$service->submit($exam,$this->student,$this->answers($s),$s->id);
        $this->assertDatabaseHas('lesson_progress',['program_id'=>$this->program->id,'student_id'=>$this->student->id,'lesson_key'=>'lesson-'.$lesson->id]);
        $preview=$this->lesson();$preview->forceFill(['free_preview'=>true])->save();
        $url='/ar/programs/'.$this->program->slug.'/preview/'.$preview->id;
        $this->get($url)->assertOk();app(LessonProgression::class)->save($preview,['requirements'=>['release_at'=>now()->addDay()->toIso8601String()]]);
        $preview->forceFill(['free_preview'=>true])->save();$this->get($url)->assertNotFound();
    }
}
