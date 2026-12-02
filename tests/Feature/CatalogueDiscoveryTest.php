<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\{Category, HomeSection, InstructorProfile, Program};
use App\Services\{CatalogueImporter, PublicDiscoveryData, SiteEditor};
use Illuminate\Support\Facades\{Cache, DB};
use Tests\TeachingCase;

class CatalogueDiscoveryTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp(); $this->withoutVite(); Cache::flush();
    }

    private function category(string $slug, ?Category $parent = null, array $extra = []): Category
    {
        return Category::create($extra + ['slug' => $slug, 'parent_id' => $parent?->id, 'name' => ['ar' => 'تصنيف '.$slug, 'en' => 'Category '.$slug, 'fr' => 'Catégorie '.$slug],
            'active' => true, 'show_on_home' => true, 'colour' => '#123456', 'icon_key' => 'book', 'position' => 1]);
    }

    private function comingSoon(string $code, Category $category, array $extra = []): Program
    {
        $p = Program::create($extra + ['code' => $code, 'slug' => strtolower($code), 'department_id' => $this->program->department_id, 'category_id' => $category->id,
            'title' => ['ar' => 'برنامج '.$code, 'en' => $code.' course', 'fr' => $code.' cours'], 'summary' => ['ar' => 'ملخص'], 'waitlist_only' => true,
            'staff_notes' => ['key' => 'CATALOGUE-STAFF-SECRET'], 'content' => ['units' => [['title' => 'وحدة', 'summary' => 'ملخص الوحدة', 'lessons' => [['content' => 'CATALOGUE-LESSON-SECRET']]]]]]);
        $p->refresh(); $p->transitionTo(ProgramState::InReview); $p->transitionTo(ProgramState::Approved);
        return $p;
    }

    public function test_category_tree_counts_descendants_limits_samples_and_hides_private_or_inactive_branches(): void
    {
        $root = $this->category('root'); $child = $this->category('child', $root);
        $empty = $this->category('empty'); $hidden = $this->category('HIDDEN-BRANCH', null, ['active' => false]); $hiddenChild = $this->category('HIDDEN-DESCENDANT', $hidden);
        foreach (range(1, 6) as $n) $this->comingSoon('CS'.$n, $child);
        $this->comingSoon('HIDDEN-COURSE', $hiddenChild);
        $this->getJson('/en/categories')->assertOk()->assertDontSee('HIDDEN-BRANCH')->assertDontSee('HIDDEN-DESCENDANT')->assertDontSee('HIDDEN-COURSE');
        $tree = $this->getJson('/en/categories')->json('categories');
        $node = collect($tree)->firstWhere('id', $root->id);
        $this->assertSame(6, $node['programs_count']); $this->assertCount(4, $node['courses']);
        $this->assertSame(6, $node['children'][0]['programs_count']); $this->assertCount(4, $node['children'][0]['courses']);
        $this->assertSame(0, collect($tree)->firstWhere('id', $empty->id)['programs_count']);
        $this->getJson('/en/categories/HIDDEN-DESCENDANT')->assertNotFound();
        $this->getJson('/en/programs')->assertDontSee('HIDDEN-COURSE');
        $this->getJson('/en/programs/hidden-course')->assertNotFound();
        foreach (['CATALOGUE-STAFF-SECRET', 'CATALOGUE-LESSON-SECRET', 'catalogue_baseline', 'staff_notes', $this->teacher->email] as $private) $this->getJson('/en/categories')->assertDontSee($private);
    }

    public function test_parent_category_url_overrides_query_category_and_all_filters_sort_and_pagination_validate(): void
    {
        $root = $this->category('parent'); $child = $this->category('kid', $root); $other = $this->category('other');
        $first = $this->comingSoon('FIRST', $child, ['level' => 'beginner', 'age_range' => 'adult']);
        $first->created_at = now()->subDays(5); $first->save();
        $last = $this->comingSoon('LAST', $root, ['level' => 'advanced']); $this->comingSoon('OUTSIDE', $other);
        $this->getJson('/en/categories/parent?category_id='.$other->id)->assertOk()->assertJsonPath('programs.total', 2)->assertJsonCount(1, 'subcategories')->assertJsonPath('filters.category_id', $root->id);
        $this->getJson('/en/programs?category_id='.$root->id.'&availability=coming_soon&level=beginner&age_range=adult&language=en&q=FIRST&sort=newest')
            ->assertOk()->assertJsonPath('programs.total', 1)->assertJsonPath('programs.data.0.id', $first->id)->assertJsonPath('programs.data.0.availability', 'coming_soon');
        $this->getJson('/en/categories/parent?sort=newest')->assertJsonPath('programs.data.0.id', $last->id);
        $this->getJson('/en/categories/parent?sort=title')->assertJsonPath('programs.data.0.id', $first->id);
        foreach (range(1, 14) as $n) $this->comingSoon('PAGE'.sprintf('%02d', $n), $child);
        $this->getJson('/fr/programs?category_id='.$root->id.'&page=2')->assertJsonPath('programs.total', 16)->assertJsonCount(4, 'programs.data')->assertJsonPath('programs.current_page', 2);
        foreach (['sort' => 'unsafe', 'availability' => 'draft', 'language' => 'de', 'page' => '0', 'q' => ['nested']] as $field => $value) $this->getJson('/en/programs?'.http_build_query([$field => $value]))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->getJson('/en/programs?availability=registration_open')->assertJsonPath('programs.total', 1);
    }

    public function test_new_home_kinds_preserve_selection_order_latest_order_bounds_and_approval(): void
    {
        $category = $this->category('home');
        $older = $this->comingSoon('OLDER', $category); $older->created_at = now()->subDays(5); $older->save();
        $newer = $this->comingSoon('NEWER', $category);
        HomeSection::create(['kind' => 'featured_courses', 'content' => [], 'selection' => [$newer->id, $this->program->id, $older->id], 'enabled' => true, 'position' => 0]);
        HomeSection::create(['kind' => 'latest_courses', 'content' => [], 'selection' => [$older->id], 'enabled' => true, 'position' => 1]);
        HomeSection::create(['kind' => 'category_sections', 'content' => [], 'selection' => [$category->id], 'enabled' => true, 'position' => 2]);
        $r = $this->getJson('/en/data/site')->assertOk()->assertJsonPath('sections.0.items.0.id', $newer->id)->assertJsonPath('sections.0.items.2.id', $older->id)
            ->assertJsonPath('sections.1.items.0.id', $newer->id)->assertJsonPath('sections.2.category_sections.0.category.id', $category->id);
        foreach (['CATALOGUE-STAFF-SECRET', 'CATALOGUE-LESSON-SECRET', 'staff_notes', 'catalogue_baseline'] as $private) $r->assertDontSee($private);
        foreach (range(1, 15) as $n) $this->comingSoon('HOME'.$n, $category);
        $this->getJson('/en/data/site')->assertJsonCount(12, 'sections.1.items')->assertJsonCount(12, 'sections.2.category_sections.0.courses');
        $this->app->instance('env', 'production'); config(['public-site.copy_approved' => true]);
        $this->getJson('/en/data/site')->assertJsonPath('sections', []);
    }

    public function test_course_allowlist_exact_locale_profile_consent_and_coming_soon_do_not_grant_a_seat(): void
    {
        $cat = $this->category('detail');
        $p = $this->comingSoon('DETAIL', $cat, ['content' => ['audience' => ['ar' => 'جمهور'], 'reference_time' => ['ar' => 'وقت'], 'teaching_method' => ['ar' => 'طريقة'], 'proposed' => true,
            'units' => [['title' => 'عنوان', 'summary' => 'ملخص', 'lessons' => [['content' => 'CATALOGUE-LESSON-SECRET']], 'rubric' => 'RUBRIC-SECRET']], 'private' => 'OTHER-SECRET']]);
        $p->cohorts()->create(['name' => 'Not open', 'teacher_id' => $this->teacher->id, 'capacity' => 5, 'timezone' => 'UTC', 'weekdays' => [1], 'start_time' => '18:00', 'start_date' => now()->addWeek()->toDateString()]);
        $profile = new InstructorProfile(['user_id' => $this->teacher->id, 'slug' => 'public-detail-teacher', 'display_name' => 'Consented teacher']);
        $profile->forceFill(['visibility' => 'public', 'public_consent' => true, 'approved_at' => now()])->save();
        $this->getJson('/ar/programs/detail')->assertOk()->assertJsonPath('course.units.0.summary', 'ملخص')->assertJsonPath('course.audience', 'جمهور')->assertJsonPath('course.proposed', true)->assertJsonCount(1, 'course.instructors');
        $r = $this->getJson('/en/programs/detail')->assertJsonPath('course.units.0.title', '')->assertJsonPath('course.units.0.summary', '')->assertJsonPath('course.audience', '')->assertJsonPath('course.cover_url', null);
        foreach (['CATALOGUE-STAFF-SECRET', 'CATALOGUE-LESSON-SECRET', 'RUBRIC-SECRET', 'OTHER-SECRET', 'staff_notes', 'lessons', $this->teacher->email, 'user_id'] as $private) $r->assertDontSee($private);
        $profile->forceFill(['public_consent' => false])->save(); $this->getJson('/en/programs/detail')->assertJsonCount(0, 'course.instructors');
        $this->actingAs($this->student)->get('/programs')->assertOk()->assertInertia(fn ($page) => $page->has('programs', 2)->where('programs.0.waitlist_only', true)->etc());
        $this->post('/programs/'.$p->id.'/waitlist', ['student_id' => $this->student->id])->assertRedirect();
        $this->assertDatabaseHas('waitlist_requests', ['program_id' => $p->id, 'student_id' => $this->student->id]);
        $this->assertSame(0, $p->cohorts()->first()->enrollments()->count()); $this->assertSame(0, DB::table('invoices')->count());
        $p->waitlist_only = false; $p->save(); $this->getJson('/en/programs/detail')->assertNotFound();
    }

    public function test_catalogue_cache_is_invalidated_by_home_category_course_and_consent_changes_and_never_crosses_html_json(): void
    {
        $cat = $this->category('cache'); $p = $this->comingSoon('CACHE', $cat);
        $this->get('/en/programs')->assertOk()->assertHeader('X-Public-Cache', 'MISS');
        $this->getJson('/en/programs')->assertOk()->assertHeader('X-Public-Cache', 'BYPASS')->assertJsonPath('programs.total', 2);
        $this->getJson('/en/programs?unvalidated=PRIVATE-QUERY')->assertOk()->assertDontSee('PRIVATE-QUERY');
        DB::enableQueryLog(); DB::flushQueryLog();
        app(PublicDiscoveryData::class)->catalogue([], 'programs');
        $this->assertCount(0, DB::getQueryLog()); DB::disableQueryLog();
        $this->getJson('/en/categories')->assertOk();
        $cat->update(['name' => ['en' => 'Changed category']]);
        $node = collect($this->getJson('/en/categories')->json('categories'))->firstWhere('id', $cat->id); $this->assertSame('Changed category', $node['name']['en']);
        $this->getJson('/ar/programs/cache')->assertJsonPath('course.summary.ar', 'ملخص');
        $p->update(['summary' => ['ar' => 'ملخص جديد']]); $this->getJson('/ar/programs/cache')->assertJsonPath('course.summary.ar', 'ملخص جديد');
        $this->getJson('/en/data/site')->assertJsonPath('sections', []);
        $section = HomeSection::create(['kind' => 'latest_courses', 'content' => [], 'selection' => [], 'position' => 0, 'enabled' => true]);
        $this->getJson('/en/data/site')->assertJsonCount(1, 'sections');
        $section->delete(); $this->getJson('/en/data/site')->assertJsonPath('sections', []);
    }

    public function test_home_editor_new_kinds_keep_policy_validation_and_waitlist_family_boundaries(): void
    {
        $admin = $this->account('super_admin');
        $sections = collect(['latest_courses', 'category_sections'])->map(fn ($kind) => ['kind' => $kind, 'enabled' => true, 'copy_approved' => false,
            'content' => array_fill_keys(['ar', 'en', 'fr'], ['title' => 'Editor fixture']), 'selection' => []])->all();
        $this->actingAs($this->student)->putJson('/admin/home-sections', ['sections' => $sections])->assertForbidden();
        $this->actingAs($admin)->putJson('/admin/home-sections', ['sections' => $sections])->assertOk();
        $this->assertSame(['latest_courses', 'category_sections'], HomeSection::orderBy('position')->pluck('kind')->all());
        $invalid = $sections; $invalid[0]['kind'] = 'unregistered_vendor';
        $this->putJson('/admin/home-sections', ['sections' => $invalid])->assertUnprocessable()->assertJsonValidationErrors('sections.0.kind');
        $other = $this->account('student');
        $this->actingAs($this->student)->postJson('/programs/'.$this->program->id.'/waitlist', ['student_id' => $other->id])->assertUnprocessable();
        $this->assertDatabaseMissing('waitlist_requests', ['student_id' => $other->id]);
        $category = $this->category('guardian-interest'); $p = $this->comingSoon('INTEREST', $category);
        $guardian = $this->account('guardian'); $child = $this->account('student', ['guardian_id' => $guardian->id]);
        $this->actingAs($child)->postJson('/programs/'.$p->id.'/waitlist', ['student_id' => $child->id])->assertForbidden();
        foreach (range(1, 2) as $attempt) $this->actingAs($guardian)->post('/programs/'.$p->id.'/waitlist', ['student_id' => $child->id])->assertRedirect();
        $this->assertSame(1, DB::table('waitlist_requests')->where('program_id', $p->id)->count());
        $p->transitionTo(ProgramState::Draft);
        $this->actingAs($this->student)->postJson('/programs/'.$p->id.'/waitlist', ['student_id' => $this->student->id])->assertForbidden();
    }

    public function test_imported_catalogue_is_browsable_with_safe_summary_units_and_proposed_copy_pending(): void
    {
        app(CatalogueImporter::class)->run(false);
        $this->getJson('/ar/programs?availability=coming_soon')->assertOk()->assertJsonPath('programs.total', 58)->assertJsonCount(12, 'programs.data');
        $r = $this->getJson('/ar/programs/ar00')->assertOk()->assertJsonCount(4, 'course.units')->assertJsonPath('course.availability', 'coming_soon')->assertJsonCount(1, 'course.next_programs');
        foreach (['قرار النجاح', 'المتابعة والمنتصف', 'assessments_and_decisions', 'staff_notes', 'legacy_hashes', 'catalogue_baseline', 'lessons'] as $private) $r->assertDontSee($private);
        $this->getJson('/en/programs/aq02')->assertOk()->assertJsonPath('course.title', ['ar' => 'بناء الفهم العقدي وحسن السؤال'])->assertJsonPath('course.audience', '')->assertJsonPath('course.units.0.summary', '')->assertJsonPath('course.prerequisites.0.code', 'AQ01');
        $root = Category::where('slug', 'quran')->firstOrFail();
        $this->getJson('/ar/categories/quran')->assertJsonPath('programs.total', 19)->assertJsonCount(4, 'subcategories');
        $this->getJson('/ar/programs?category_id='.$root->id.'&availability=coming_soon')->assertJsonPath('programs.total', 19);
    }
}
