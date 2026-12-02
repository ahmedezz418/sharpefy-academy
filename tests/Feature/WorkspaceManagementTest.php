<?php

namespace Tests\Feature;

use App\Models\{User, Program, Department, Category};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceManagementTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([\Database\Seeders\RoleSeeder::class, \Database\Seeders\DepartmentSeeder::class]);
    }
    private function user(string $role): User
    {
        $u = User::factory()->create(); $u->forceFill(['status' => 'approved'])->save();$u->assignRole($role);$this->enrollStaff($u);return $u;
    }
    private function course(?Category $category, ?int $tier, string $state): Program
    {
        $p=Program::create(['code'=>uniqid('WS'),'slug'=>uniqid('ws-'),'department_id'=>Department::first()->id,'category_id'=>$category?->id,'title'=>['en'=>'Workspace course'],'sessions_count'=>4,'minutes_per_session'=>45,'weeks'=>4]);
        $p->forceFill(['membership_tier'=>$tier,'state'=>$state])->save();return $p;
    }
    public function test_course_filters_compose_and_global_overview_is_not_confused_with_filtered_count(): void
    {
        config(['app.fallback_locale' => 'ar']);
        $a=Category::create(['slug'=>'cat-a','name'=>['en'=>'Category A'],'position'=>0]);
        $b=Category::create(['slug'=>'cat-b','name'=>['en'=>'Category B'],'position'=>1]);
        $wanted=$this->course($a,1,'registration_open');$this->course($b,1,'draft');$this->course($a,2,'in_review');$this->course($a,null,'draft');
        $admin = $this->user('admin');
        $admin->forceFill(['locale' => 'ar'])->save();
        $this->actingAs($admin)->get('/admin/programs?category='.$a->id.'&membership=1&state=registration_open')
            ->assertOk()->assertInertia(fn($page)=>$page->component('Admin/Programs/Index')->has('programs.data',1)->where('programs.data.0.id',$wanted->id)->where('overview.total',4)->where('overview.draft',2)->where('overview.review',1)->where('programs.data.0.lessons_count',0)->where('programs.data.0.category','Category A'));
        $this->get('/admin/programs?membership=none')->assertInertia(fn($page)=>$page->has('programs.data',1)->where('programs.data.0.membership_tier',null));
        $this->get('/admin/programs?membership=99')->assertSessionHasErrors('membership');
    }
    public function test_admin_category_choices_use_available_names_and_prefer_the_current_language(): void
    {
        config(['app.fallback_locale' => 'ar']);
        $category = Category::create(['slug' => 'french-only', 'name' => ['fr' => 'Francais'], 'position' => 0]);
        $program = $this->course($category, null, 'draft');
        $admin = $this->user('admin');
        $admin->forceFill(['locale' => 'ar'])->save();
        $this->actingAs($admin)->get('/admin/programs')->assertInertia(fn ($page) => $page
            ->where('programs.data.0.category', 'Francais')->where('categories.0.name', 'Francais'));
        $this->get('/admin/programs/'.$program->id)->assertInertia(fn ($page) => $page->where('categories.0.name', 'Francais'));
        $category->setTranslation('name', 'ar', 'Arabic label')->save();
        $this->get('/admin/programs')->assertInertia(fn ($page) => $page
            ->where('programs.data.0.category', 'Arabic label')->where('categories.0.name', 'Arabic label'));
    }
    public function test_people_tabs_keep_accurate_totals_and_return_only_safe_profile_fields(): void
    {
        $admin=$this->user('admin');$student=$this->user('student');$teacher=$this->user('teacher');
        $teacher->forceFill(['phone'=>'+33123456789'])->save();
        $this->actingAs($admin)->get('/admin/users?role=teacher')->assertOk()->assertInertia(fn($page)=>$page->component('Admin/Users')->has('users.data',1)->where('users.data.0.id',$teacher->id)->where('users.data.0.phone','+33123456789')->where('users.data.0.can_impersonate',false)->where('overview.students',1)->where('overview.teachers',1)->where('overview.total',3)->missing('users.data.0.password')->missing('users.data.0.two_factor_secret'));
        $this->actingAs($this->user('super_admin'))->get('/admin/users?role=student')->assertInertia(fn($page)=>$page->where('users.data.0.id',$student->id)->where('users.data.0.can_impersonate',true));
    }
    public function test_management_metrics_and_filters_are_not_available_to_learners_or_teachers(): void
    {
        foreach(['student','teacher'] as $role){$this->actingAs($this->user($role))->get('/admin/programs')->assertForbidden();$this->get('/admin/users')->assertForbidden();}
    }
}
