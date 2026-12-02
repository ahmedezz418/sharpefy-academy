<?php

namespace Tests\Feature;

use App\Models\{CourseReview, InstructorProfile, ContentPage, HomeSection, NotificationTemplate};
use App\Navigation\Navigation;
use App\Services\StaffRoles;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TeachingCase;

class CloseLoopAdminScreenTest extends TeachingCase
{
    private const SCREENS = [
        'categories' => ['Categories', 'categories.manage'],
        'home-sections' => ['HomeSections', 'home.manage'],
        'reports' => ['Reports', 'reports.view'],
        'settings' => ['Settings', 'settings.manage'],
        'roles' => ['Roles', null],
        'notification-templates' => ['NotificationTemplates', 'templates.manage'],
        'pages' => ['Pages', 'pages.manage'],
        'audit' => ['Audit', 'audit.view'],
        'reviews' => ['Reviews', 'reviews.manage'],
        'instructor-profiles' => ['InstructorProfiles', 'instructors.manage'],
        'users/import' => ['UsersImport', 'users.transfer'],
    ];

    public function test_all_eleven_screens_serve_identical_payloads_for_html_inertia_json_and_xhr(): void
    {
        $admin = $this->account('super_admin');
        $this->actingAs($admin);
        HomeSection::create(['kind' => 'hero', 'content' => ['ar' => ['title' => 'DEMO']], 'selection' => [], 'position' => 0, 'enabled' => true]);
        ContentPage::create(['slug' => 'about', 'version' => 1, 'titles' => ['ar' => 'DEMO'], 'bodies' => ['ar' => 'DEMO'], 'author_id' => $admin->id]);
        CourseReview::create(['program_id' => $this->program->id, 'student_id' => $this->student->id, 'rating' => 4, 'body' => 'DEMO']);
        InstructorProfile::create(['user_id' => $this->teacher->id, 'slug' => 'demo-screen', 'display_name' => 'DEMO']);
        NotificationTemplate::create(['event' => 'course_answer', 'locale' => 'en', 'subject' => 'DEMO', 'body' => 'DEMO']);
        activity('test')->causedBy($admin)->withProperties(['secret' => 'PRIVATE-SECRET'])->event('loop.test')->log('PRIVATE-DESCRIPTION');
        foreach (self::SCREENS as $path => [$component]) {
            $url = '/admin/'.$path;
            $json = $this->getJson($url)->assertOk()->json();
            $html = $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Admin/'.$component, false)->where('data', $json)->has('abilities'));
            $inertia = $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => $html->viewData('page')['version'], 'X-Requested-With' => 'XMLHttpRequest'])->assertOk();
            $this->assertSame('Admin/'.$component, $inertia->json('component'));
            $this->assertSame($json, $inertia->json('props.data'));
            $inertia->assertDontSee('PRIVATE-SECRET')->assertDontSee('PRIVATE-DESCRIPTION');
            $this->assertSame($json, $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json());
            foreach ($inertia->json('props.abilities') as $allowed) $this->assertIsBool($allowed);
        }
    }

    public function test_student_teacher_and_unenrolled_staff_cannot_bypass_screen_gates_in_either_mode(): void
    {
        foreach (self::SCREENS as $path => $_) {
            $this->getJson('/admin/'.$path)->assertUnauthorized();
            $this->get('/admin/'.$path)->assertRedirect('/admin/login');
        }
        foreach ([$this->student, $this->teacher] as $user) {
            $this->actingAs($user);
            foreach (self::SCREENS as $path => $_) {
                $this->getJson('/admin/'.$path)->assertForbidden();
                $this->get('/admin/'.$path)->assertForbidden();
            }
        }
        $staff = $this->account('super_admin');
        $staff->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        $this->actingAs($staff);
        foreach (self::SCREENS as $path => $_) {
            $this->getJson('/admin/'.$path)->assertStatus(423);
            $this->get('/admin/'.$path)->assertRedirect('/account/security');
        }
    }

    public function test_navigation_and_direct_access_follow_each_custom_screen_permission_and_revocation(): void
    {
        $super = $this->account('super_admin');
        $staff = $this->account('student');
        $service = app(StaffRoles::class);
        $role = $service->save($super, ['name' => 'staff_loop', 'permissions' => []]);
        $service->assign($super, $staff, $role);
        $staff->forceFill(['two_factor_secret' => encrypt('TESTSECRET'), 'two_factor_confirmed_at' => now()])->save();
        foreach (self::SCREENS as $path => [$component, $permission]) {
            if (! $permission) continue;
            $service->save($super, ['permissions' => [$permission]], $role);
            $staff = $staff->fresh();
            $links = collect(app(Navigation::class)->for($staff))->pluck('items')->flatten(1)->keyBy('href');
            $this->assertTrue($links->has('/admin/'.$path), $path);
            $item = $links->get('/admin/'.$path);
            foreach (['ar', 'en', 'fr'] as $locale) {
                $this->assertNotSame('redesign.nav_'.$item['key'], $item['labels'][$locale]);
                $this->assertNotEmpty($item['keywords_by_locale'][$locale]);
            }
            $this->actingAs($staff)->get('/admin/'.$path)->assertOk();
            $this->getJson('/admin/'.$path)->assertOk();
            foreach (self::SCREENS as $other => $_) if ($other !== $path) {
                $this->assertFalse($links->has('/admin/'.$other), $other);
                $this->getJson('/admin/'.$other)->assertForbidden();
            }
        }
        $service->save($super, ['permissions' => []], $role);
        $this->actingAs($staff->fresh())->get('/admin/users/import')->assertForbidden();
        $this->assertNotContains('/admin/users/import', collect(app(Navigation::class)->for($staff->fresh()))->pluck('items')->flatten(1)->pluck('href'));
        $this->actingAs($this->account('admin'))->get('/admin/roles')->assertForbidden();
    }

    public function test_reports_have_a_shared_utc_default_but_explicit_invalid_ranges_still_fail(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-02 10:00:00', 'UTC'));
        $this->actingAs($this->account('admin'));
        $implicit = $this->getJson('/admin/reports')->assertOk()->json();
        $this->assertSame($implicit, $this->getJson('/admin/reports?from=2026-11-01&to=2026-11-02')->assertOk()->json());
        $this->get('/admin/reports')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Reports', false));
        foreach (['from=2026-11-01', 'to=2026-11-02', 'from=bad&to=bad', 'from=2026-11-03&to=2026-11-02'] as $range) {
            $this->getJson('/admin/reports?'.$range)->assertUnprocessable();
        }
        $this->get('/admin/reports?format=csv')->assertOk()->assertDownload('reports.csv');
    }

    public function test_pending_badges_are_scoped_to_authorized_moderators(): void
    {
        $admin = $this->account('super_admin');
        $review = new CourseReview(['program_id' => $this->program->id, 'student_id' => $this->student->id, 'rating' => 4, 'body' => 'DEMO review']);
        $review->save();
        $profile = new InstructorProfile(['user_id' => $this->teacher->id, 'slug' => 'pending-demo', 'display_name' => 'DEMO teacher']);
        $profile->public_consent = true; $profile->save();
        $items = collect(app(Navigation::class)->for($admin))->pluck('items')->flatten(1)->keyBy('href');
        $this->assertSame(1, $items['/admin/reviews']['badge']);
        $this->assertSame(1, $items['/admin/instructor-profiles']['badge']);
        $profile->public_consent = false; $profile->save();
        $this->assertSame(0, collect(app(Navigation::class)->for($admin))->pluck('items')->flatten(1)->keyBy('href')['/admin/instructor-profiles']['badge']);
        $this->assertFalse(collect(app(Navigation::class)->for($this->student))->pluck('items')->flatten(1)->contains('badge_source', 'pending_reviews'));
    }
}
