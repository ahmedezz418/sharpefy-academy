<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\{Category, HomeSection, Program};
use App\Services\SiteEditor;
use Illuminate\Support\Facades\DB;
use Tests\TeachingCase;

class CloseLoopPublicDataTest extends TeachingCase
{
    public function test_category_carousels_preserve_order_listing_gates_and_private_material_isolation(): void
    {
        $first = Category::create(['slug' => 'carousel-first', 'name' => ['ar' => 'DEMO أ', 'en' => 'DEMO A', 'fr' => 'DEMO A'], 'position' => 1, 'active' => true, 'show_on_home' => true]);
        $second = Category::create(['slug' => 'carousel-second', 'name' => ['ar' => 'DEMO ب', 'en' => 'DEMO B', 'fr' => 'DEMO B'], 'position' => 2, 'active' => true, 'show_on_home' => true]);
        $hidden = Category::create(['slug' => 'carousel-hidden', 'name' => ['en' => 'HIDDEN-CATEGORY'], 'active' => false, 'show_on_home' => true]);
        $this->program->update(['category_id' => $first->id, 'content' => ['key' => 'PRIVATE-HANDBOOK'], 'staff_notes' => ['key' => 'SECRET-ANSWER-KEY']]);
        $draft = $this->program->replicate(); $draft->code = 'DRAFT'; $draft->slug = 'draft-carousel'; $draft->title = ['en' => 'PRIVATE-DRAFT']; $draft->state = ProgramState::Draft; $draft->save();
        HomeSection::create(['kind' => 'categories', 'content' => ['en' => ['title' => 'DEMO sections']], 'selection' => [$second->id, $hidden->id, $first->id], 'position' => 0, 'enabled' => true]);
        $response = $this->getJson('/en/data/site')->assertOk();
        $response->assertJsonPath('sections.0.category_sections.0.category.id', $first->id)
            ->assertJsonPath('sections.0.category_sections.0.courses.0.id', $this->program->id)
            ->assertJsonPath('sections.0.category_sections.1.category.id', $second->id)
            ->assertJsonPath('sections.0.category_sections.1.courses', [])
            ->assertJsonCount(2, 'sections.0.items')->assertJsonCount(2, 'sections.0.category_sections');
        foreach (['SECRET-ANSWER-KEY', 'PRIVATE-HANDBOOK', 'PRIVATE-DRAFT', 'HIDDEN-CATEGORY', $this->teacher->email, $this->student->email] as $secret) $response->assertDontSee($secret);
        $course = $response->json('sections.0.category_sections.0.courses.0');
        // 012 extends the explicit card allowlist for generated covers and coming-soon discovery.
        $this->assertSame(['id', 'slug', 'code', 'title', 'summary', 'state', 'waitlist_only', 'availability', 'category_id', 'category', 'level', 'age_range', 'sessions_count', 'minutes_per_session', 'weeks', 'cover_url', 'url'], array_keys($course));
        $this->program->forceFill(['state' => ProgramState::Approved])->save();
        $this->getJson('/en/data/site')->assertJsonPath('sections.0.category_sections.0.courses', []);
        $first->update(['show_on_home' => false]);
        $this->getJson('/en/data/site')->assertJsonCount(1, 'sections.0.category_sections');
    }

    public function test_carousels_are_bounded_per_category_and_do_not_query_once_per_category(): void
    {
        $categories = collect(range(1, 3))->map(fn ($i) => Category::create(['slug' => 'bounded-'.$i, 'name' => ['en' => 'DEMO '.$i], 'active' => true, 'show_on_home' => true]));
        foreach ($categories as $category) foreach (range(1, 14) as $i) {
            $p = $this->program->replicate(); $p->code = 'D'.$category->id.'-'.sprintf('%02d', $i); $p->slug = strtolower($p->code); $p->category_id = $category->id; $p->save();
        }
        $section = HomeSection::create(['kind' => 'categories', 'content' => [], 'selection' => [$categories[0]->id], 'enabled' => true, 'position' => 0]);
        DB::enableQueryLog(); app(SiteEditor::class)->publicHome(); $one = count(DB::getQueryLog()); DB::flushQueryLog();
        $section->update(['selection' => $categories->pluck('id')->all()]); DB::flushQueryLog();
        $data = app(SiteEditor::class)->publicHome(); $many = count(DB::getQueryLog()); DB::disableQueryLog();
        $this->assertSame($one, $many); $this->assertLessThanOrEqual(3, $many);
        foreach ($data[0]['category_sections'] as $row) {
            $this->assertCount(12, $row['courses']);
            $this->assertStringEndsWith('-01', $row['courses'][0]['slug']);
            $this->assertStringEndsWith('-12', $row['courses'][11]['slug']);
        }
    }

    public function test_home_handles_empty_selection_empty_configuration_and_production_approval(): void
    {
        $this->getJson('/ar/data/site')->assertJsonPath('sections', []);
        $category = Category::create(['slug' => 'eligible', 'name' => ['ar' => 'DEMO'], 'active' => true, 'show_on_home' => true]);
        $block = HomeSection::create(['kind' => 'categories', 'content' => ['ar' => ['title' => 'DEMO']], 'selection' => [], 'position' => 2, 'enabled' => true]);
        $this->getJson('/ar/data/site')->assertJsonPath('sections.0.items.0.id', $category->id);
        $this->app->instance('env', 'production'); config(['public-site.copy_approved' => true]);
        $this->getJson('/ar/data/site')->assertJsonPath('sections', []);
        $block->approved_at = now(); $block->save();
        $this->getJson('/ar/data/site')->assertJsonCount(1, 'sections');
        config(['public-site.copy_approved' => false]);
        $this->getJson('/ar/data/site')->assertJsonPath('sections', []);
        $this->app->instance('env', 'testing'); $block->update(['enabled' => false]);
        $this->getJson('/ar/data/site')->assertJsonPath('sections', []);
    }
}
