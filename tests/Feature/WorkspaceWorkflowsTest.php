<?php

namespace Tests\Feature;

use App\Models\{User, Program, Department, Category, Lesson, Cohort, ClassSession, Invoice, BundleMembership, WorkspaceSavedView, WorkspaceBulkReview};
use App\Services\{BundleMemberships, PaymentService, CourseReadiness};
use App\Payments\GatewayEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Queue, Storage};
use Spatie\Permission\Models\{Role, Permission};
use Tests\TestCase;

class WorkspaceWorkflowsTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([\Database\Seeders\RoleSeeder::class, \Database\Seeders\DepartmentSeeder::class]);
        Queue::fake(); config(['payments.gateways.fake.enabled' => true]);
    }
    private function user(string $role = 'student', string $status = 'approved'): User
    {
        $u = User::factory()->create(['timezone' => 'Africa/Cairo']);$u->forceFill(['status' => $status])->save();$u->assignRole($role);$this->enrollStaff($u);return $u;
    }
    private function restrictedStaff(): User
    {
        $role = Role::create(['name' => 'workspace_support', 'guard_name' => 'web']);
        foreach (['users.manage', 'dashboard.view'] as $name) $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        $u = $this->user('workspace_support');
        $u->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();return $u;
    }
    private function course(?int $tier = null): Program
    {
        $p = Program::create(['code' => uniqid('WF'), 'slug' => uniqid('wf-'), 'department_id' => Department::first()->id,
            'title' => ['ar' => 'دورة', 'en' => 'Course', 'fr' => 'Cours'], 'summary' => ['ar' => 'وصف', 'en' => 'Description', 'fr' => 'Description'],
            'sessions_count' => 4, 'minutes_per_session' => 45, 'weeks' => 4]);
        $p->forceFill(['state' => 'registration_open', 'membership_tier' => $tier])->save();return $p;
    }
    private function paid(User $u): Invoice
    {
        $i=app(BundleMemberships::class)->invoice($u,'pass_insight');
        $p=app(PaymentService::class)->start($i,'fake',['success'=>'http://localhost/billing','cancel'=>'http://localhost/billing','webhook'=>'http://localhost/webhooks/fake']);
        app(PaymentService::class)->handleEvent('fake',new GatewayEvent('wf-'.$p->id,'confirmed',$p->id,$p->amount_cents,'fake_'.$p->id));return $i->fresh();
    }
    public function test_saved_filters_are_private_and_reject_unknown_or_invalid_fields(): void
    {
        $a=$this->user('admin');$b=$this->user('admin');
        $this->actingAs($a)->postJson('/workspace/views',['scope'=>'users','name'=>'Pending learners','filters'=>['role'=>'student','status'=>'pending']])->assertCreated();
        $view=WorkspaceSavedView::first();
        $this->getJson('/workspace/views?scope=users')->assertJsonCount(1,'items')->assertJsonPath('items.0.filters.role','student');
        $this->postJson('/workspace/views',['scope'=>'users','name'=>'Pending learners','filters'=>['role'=>'student']])->assertStatus(422);
        $this->postJson('/workspace/views',['scope'=>'users','name'=>'Unsafe','filters'=>['url'=>'/admin/audit']])->assertStatus(422);
        $this->postJson('/workspace/views',['scope'=>'courses','name'=>'Invalid','filters'=>['readiness'=>'bad']])->assertStatus(422);
        $this->actingAs($b)->getJson('/workspace/views?scope=users')->assertJsonCount(0,'items');
        $this->deleteJson('/workspace/views/'.$view->id)->assertNotFound();
        $this->actingAs($a)->deleteJson('/workspace/views/'.$view->id)->assertNoContent();
    }
    public function test_bulk_preview_does_not_mutate_and_approval_is_audited_once(): void
    {
        $a=$this->user('admin');$s=$this->user('student','pending');$t=$this->user('teacher','pending');
        $data=['scope'=>'users','ids'=>[$s->id,$t->id],'action'=>'approve'];
        $response=$this->actingAs($a)->postJson('/workspace/bulk/preview',$data)->assertOk()->assertJsonCount(2,'items');
        $this->assertSame('pending',$s->fresh()->status);$id=$response->json('review_id');
        $this->postJson('/workspace/bulk/apply',['review_id'=>$id,'action'=>'membership','value'=>3])->assertOk()->assertJsonPath('changed',2);
        $this->assertSame('approved',$s->fresh()->status);$this->assertSame('approved',$t->fresh()->status);
        $this->assertSame(2,\Spatie\Activitylog\Models\Activity::where('event','user.approved')->count());
        $this->postJson('/workspace/bulk/apply',['review_id'=>$id])->assertStatus(409);
    }
    public function test_bulk_is_all_or_nothing_for_forbidden_or_nonpending_users(): void
    {
        $a=$this->user('admin');$s=$this->user('student','pending');$staff=$this->user('admin','pending');
        $this->actingAs($a)->postJson('/workspace/bulk/preview',['scope'=>'users','ids'=>[$s->id,$staff->id],'action'=>'approve'])->assertForbidden();
        $this->assertSame('pending',$s->fresh()->status);$this->assertDatabaseCount('workspace_bulk_reviews',0);
        $this->postJson('/workspace/bulk/preview',['scope'=>'users','ids'=>[$s->id,$s->id],'action'=>'approve'])->assertStatus(422);
        $this->postJson('/workspace/bulk/preview',['scope'=>'users','ids'=>[$s->id],'action'=>'membership','value'=>3])->assertStatus(422);
    }
    public function test_review_rejects_another_actor_stale_data_expiry_and_reversed_permissions(): void
    {
        $a=$this->user('admin');$b=$this->user('admin');$p=$this->course();$q=$this->course();
        $review=$this->actingAs($a)->postJson('/workspace/bulk/preview',['scope'=>'courses','ids'=>[$p->id,$q->id],'action'=>'membership','value'=>2])->assertOk()->json('review_id');
        $this->actingAs($b)->postJson('/workspace/bulk/apply',['review_id'=>$review])->assertNotFound();
        $p->forceFill(['membership_tier'=>3])->save();
        $this->actingAs($a)->postJson('/workspace/bulk/apply',['review_id'=>$review])->assertStatus(409);$this->assertNull($q->fresh()->membership_tier);
        $fresh=$this->postJson('/workspace/bulk/preview',['scope'=>'courses','ids'=>[$q->id],'action'=>'membership','value'=>1])->json('review_id');
        $this->travel(11)->minutes();$this->postJson('/workspace/bulk/apply',['review_id'=>$fresh])->assertStatus(409);$this->assertNull($q->fresh()->membership_tier);
        $fresh=$this->postJson('/workspace/bulk/preview',['scope'=>'courses','ids'=>[$q->id],'action'=>'membership','value'=>1])->json('review_id');
        $a->syncRoles(['student']);$this->postJson('/workspace/bulk/apply',['review_id'=>$fresh])->assertForbidden();
    }
    public function test_review_rechecks_category_availability_and_never_applies_half_a_batch(): void
    {
        $admin=$this->user('admin');$p=$this->course();$q=$this->course();
        $category=Category::create(['slug'=>'bulk-cat','name'=>['en'=>'Bulk category'],'active'=>true]);
        $review=$this->actingAs($admin)->postJson('/workspace/bulk/preview',['scope'=>'courses','ids'=>[$p->id,$q->id],'action'=>'category','value'=>$category->id])->assertOk()->json('review_id');
        $category->update(['active'=>false]);$this->postJson('/workspace/bulk/apply',['review_id'=>$review])->assertStatus(422);
        $this->assertNull($p->fresh()->category_id);$this->assertNull($q->fresh()->category_id);
        $category->update(['active'=>true]);$this->postJson('/workspace/bulk/apply',['review_id'=>$review])->assertOk();
        $this->assertSame($category->id,$p->fresh()->category_id);$this->assertSame($category->id,$q->fresh()->category_id);
    }
    public function test_readiness_filter_and_checklist_agree_and_discovery_upload_is_authorized(): void
    {
        Storage::fake('learning');$admin=$this->user('admin');$p=$this->course(1);$q=$this->course();
        $category=Category::create(['slug'=>'ready-cat','name'=>['en'=>'Ready'],'active'=>true]);
        $lesson=Lesson::create(['program_id'=>$p->id,'position'=>1,'title'=>['en'=>'Published'],'kind'=>'text','body'=>'Lesson']);$lesson->forceFill(['status'=>'published'])->save();
        $this->actingAs($this->user('student'))->post('/admin/programs/'.$p->id.'/discovery',['category_id'=>$category->id])->assertForbidden();
        $this->actingAs($admin)->post('/admin/programs/'.$p->id.'/discovery',['category_id'=>$category->id,'cover'=>UploadedFile::fake()->image('cover.png')])->assertRedirect();
        Storage::disk('learning')->assertExists($p->fresh()->cover_path);
        $this->assertSame(100,app(CourseReadiness::class)->for($p->fresh())['percent']);
        $this->get('/admin/programs?readiness=ready')->assertInertia(fn($page)=>$page->has('programs.data',1)->where('programs.data.0.id',$p->id)->where('programs.data.0.readiness.completed',6));
        $this->get('/admin/programs?readiness=needs_work')->assertInertia(fn($page)=>$page->has('programs.data',1)->where('programs.data.0.id',$q->id));
        $this->post('/admin/programs/'.$p->id.'/discovery',['cover'=>UploadedFile::fake()->create('bad.svg',2,'image/svg+xml')])->assertSessionHasErrors('cover');
    }
    public function test_membership_card_tracks_actual_access_expiry_and_pending_billing(): void
    {
        $u=$this->user();$this->course(1);$this->course(3);$this->paid($u);
        BundleMembership::first()->update(['ends_at'=>now()->addDays(3)]);
        $this->actingAs($u)->get('/student')->assertInertia(fn($page)=>$page->where('membership.status','active')->where('membership.courses_count',1)->where('membership.days_left',3)->where('membership.action_url','/memberships'));
        $this->travel(4)->days();$this->get('/student')->assertInertia(fn($page)=>$page->where('membership.status','expired')->where('membership.courses_count',0));
        app(BundleMemberships::class)->invoice($u,'pass_insight');$this->get('/student')->assertInertia(fn($page)=>$page->where('membership.pending',true)->where('membership.action_url','/billing'));
    }
    public function test_full_user_profile_is_scoped_and_financial_details_require_separate_permission(): void
    {
        $u=$this->user();$other=$this->user();$included=$this->course(1);$this->course(3);$invoice=$this->paid($u);$this->paid($other);
        activity('users')->performedOn($u)->causedBy($u)->event('user.approved')->withProperties(['secret'=>'DO-NOT-EXPOSE'])->log('DO-NOT-EXPOSE');
        $this->actingAs($this->user('admin'))->getJson('/admin/users/'.$u->id.'/workspace')->assertOk()->assertJsonCount(1,'academics')->assertJsonPath('academics.0.program',$included->title)->assertJsonCount(1,'invoices')->assertJsonCount(1,'memberships')->assertJsonCount(1,'activity')->assertJsonPath('invoices.0.id',$invoice->id)->assertDontSee('DO-NOT-EXPOSE');
        $staff=$this->restrictedStaff();$this->actingAs($staff)->getJson('/admin/users/'.$u->id.'/workspace')->assertOk()->assertJsonPath('finance_allowed',false)->assertJsonCount(0,'invoices');
        $this->getJson('/workspace/tasks')->assertOk()->assertJsonCount(1,'groups')->assertJsonPath('groups.0.key','approvals');
        $this->getJson('/workspace/views?scope=courses')->assertForbidden();
        $this->actingAs($other)->getJson('/admin/users/'.$u->id.'/workspace')->assertForbidden();
    }
    public function test_teacher_week_is_timezone_correct_and_never_exposes_other_teachers(): void
    {
        $t=$this->user('teacher');$other=$this->user('teacher');$p=$this->course();
        $make=function($teacher)use($p){return Cohort::create(['program_id'=>$p->id,'teacher_id'=>$teacher->id,'name'=>'Circle','capacity'=>6,'timezone'=>'Africa/Cairo','weekdays'=>[1],'start_time'=>'00:30','start_date'=>'2026-11-02']);};
        $own=$make($t);$foreign=$make($other);
        $s=ClassSession::create(['cohort_id'=>$own->id,'number'=>1,'starts_at'=>'2026-11-01 22:30:00','ends_at'=>'2026-11-01 23:15:00']);
        ClassSession::create(['cohort_id'=>$foreign->id,'number'=>1,'starts_at'=>'2026-11-01 22:30:00','ends_at'=>'2026-11-01 23:15:00']);
        $this->actingAs($t)->getJson('/teacher/workspace/week?week=2026-11-02')->assertOk()->assertJsonCount(7,'days')->assertJsonCount(1,'sessions')->assertJsonPath('sessions.0.id',$s->id)->assertJsonPath('sessions.0.date','2026-11-02')->assertJsonPath('timezone','Africa/Cairo')->assertJsonPath('previous','2026-10-26');
        $this->getJson('/teacher/workspace/week?week=invalid')->assertStatus(422);
        $this->actingAs($this->user())->getJson('/teacher/workspace/week')->assertForbidden();
    }
    public function test_nonstaff_cannot_use_task_bulk_saved_view_or_profile_workflows(): void
    {
        foreach(['student','teacher'] as $role){$this->actingAs($this->user($role))->getJson('/workspace/tasks')->assertForbidden();$this->getJson('/workspace/views?scope=users')->assertForbidden();$this->postJson('/workspace/bulk/preview',['scope'=>'courses','ids'=>[1],'action'=>'membership','value'=>1])->assertForbidden();}
    }
    public function test_bulk_category_preserves_studio_draft_and_revision_guards(): void
    {
        $admin=$this->user('admin');$p=$this->course();$p->forceFill(['builder_managed'=>true,'builder_revision'=>7])->save();
        $category=Category::create(['slug'=>'studio-cat','name'=>['en'=>'Studio'],'active'=>true]);
        $data=['scope'=>'courses','ids'=>[$p->id],'action'=>'category','value'=>$category->id];
        $this->actingAs($admin)->postJson('/workspace/bulk/preview',$data)->assertStatus(422);
        $p->forceFill(['state'=>'draft'])->save();
        $review=$this->postJson('/workspace/bulk/preview',$data)->assertOk()->json('review_id');
        $this->postJson('/workspace/bulk/apply',['review_id'=>$review])->assertOk();
        $this->assertSame(8,$p->fresh()->builder_revision);
        $this->assertSame($category->id,$p->fresh()->category_id);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(\App\Services\CourseBuilder::class)->mutate($admin,$p,7,fn($course)=>null);
    }

}
