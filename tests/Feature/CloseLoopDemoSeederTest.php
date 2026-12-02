<?php

namespace Tests\Feature;

use App\Models\{User, Category, HomeSection, InstructorProfile, CourseReview, SavedCourse, ContentPage, Program, Plan};
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\{Http, Mail, Queue};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TeachingCase;

class CloseLoopDemoSeederTest extends TeachingCase
{
    public function test_local_demo_is_repeatable_has_real_relationships_and_does_not_invent_prices_or_legal_approval(): void
    {
        Http::preventStrayRequests(); Mail::fake(); Queue::fake();
        $this->app->instance('env', 'local');
        $this->seed(DemoSeeder::class);
        $counts = fn () => collect([User::class, Category::class, Program::class, HomeSection::class, InstructorProfile::class, CourseReview::class, SavedCourse::class, ContentPage::class])->mapWithKeys(fn ($model) => [$model => $model::count()])->all();
        $before = $counts();
        $password = User::where('email', 'student@afiidah.test')->value('password');
        $this->seed(DemoSeeder::class);
        $this->assertSame($before, $counts());
        $this->assertSame($password, User::where('email', 'student@afiidah.test')->value('password'));
        $this->assertGreaterThanOrEqual(3, Category::where('show_on_home', true)->where('slug', 'like', 'demo-%')->count());
        $teacher = User::where('email', 'teacher@afiidah.test')->firstOrFail();
        $profile = InstructorProfile::publiclyVisible()->where('user_id', $teacher->id)->firstOrFail();
        $this->assertSame('cairo', $profile->city); $this->assertSame(30.04, $profile->lat); $this->assertSame(31.24, $profile->lng);
        $this->assertTrue(InstructorProfile::whereNull('approved_at')->where('public_consent', true)->exists());
        $this->assertGreaterThanOrEqual(2, CourseReview::where('status', 'approved')->count());
        $this->assertTrue(CourseReview::where('status', 'pending')->exists());
        $student = User::where('email', 'student@afiidah.test')->firstOrFail();
        $this->assertTrue(SavedCourse::where('student_id', $student->id)->exists());
        $this->assertDatabaseHas('content_pages', ['slug' => 'about', 'status' => 'published', 'approved_by' => null]);
        $this->assertSame(0, ContentPage::whereIn('slug', \App\Support\PublicSite::POLICIES)->count());
        $this->assertSame(0, Plan::count());
        $this->assertSame(0, HomeSection::whereNotNull('approved_at')->count());
        $data = $this->getJson('/en/data/site')->assertOk()->json('sections');
        $categories = collect($data)->firstWhere('kind', 'categories')['category_sections'];
        $this->assertCount(3, $categories);
        foreach ($categories as $row) $this->assertNotEmpty($row['courses']);
        Http::assertNothingSent(); Mail::assertNothingSent();
    }

    public function test_demo_seed_preserves_existing_editor_composition_and_published_revisions(): void
    {
        $this->app->instance('env', 'local'); Queue::fake();
        $this->seed(DemoSeeder::class);
        HomeSection::query()->update(['enabled' => false]);
        $department = \App\Models\Department::firstOrFail();
        $department->name = ['ar' => 'OWNER-DEPARTMENT', 'en' => 'OWNER-DEPARTMENT', 'fr' => 'OWNER-DEPARTMENT']; $department->save();
        $page = ContentPage::where('slug', 'about')->firstOrFail();
        $page->bodies = ['ar' => 'OWNER-EDIT', 'en' => 'OWNER-EDIT', 'fr' => 'OWNER-EDIT']; $page->save();
        $this->seed(DemoSeeder::class);
        $this->assertSame(0, HomeSection::where('enabled', true)->count());
        $this->assertSame('OWNER-EDIT', $page->fresh()->bodies['en']);
        $this->assertSame(1, ContentPage::where('slug', 'about')->count());
        $this->assertSame('OWNER-DEPARTMENT', $department->fresh()->getTranslation('name', 'en', false));
    }

    public function test_demo_seeder_refuses_production_before_writing(): void
    {
        $before = User::count();
        $this->app->instance('env', 'production');
        try { app(DemoSeeder::class)->run(); $this->fail('Production seed must be rejected'); }
        catch (HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
        $this->assertSame($before, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'super@afiidah.test']);
        $this->assertDatabaseCount('home_sections', 0);
    }
}
