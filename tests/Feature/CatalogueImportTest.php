<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\{Category, Department, Program};
use App\Services\CatalogueImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, DB};
use Tests\TestCase;

class CatalogueImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_artifact_is_complete_verbatim_and_private_assessments_are_separate(): void
    {
        $data = json_decode(file_get_contents(base_path('data/catalogue/programs.json')), true);
        app(CatalogueImporter::class)->validate($data);
        $source = str_replace("\r\n", "\n", file_get_contents(base_path('data/catalogue/catalogue.txt')));
        $this->assertCount(58, $data['programs']);
        $this->assertCount(6, array_filter($data['programs'], fn ($p) => $p['proposed']));
        foreach ($data['programs'] as $row) {
            foreach ([$row['title']['ar'], $row['summary'], $row['audience'], $row['reference_time'], $row['teaching_method'], ...array_values($row['staff_notes'])] as $text) $this->assertStringContainsString($text, $source);
            $this->assertCount(4, $row['units']);
            foreach ($row['units'] as $unit) foreach ($unit as $text) $this->assertStringContainsString($text, $source);
        }
        $data['programs'][0]['summary'] = 'Invented editorial prose';
        $this->expectException(\InvalidArgumentException::class);
        app(CatalogueImporter::class)->validate($data);
    }

    public function test_dry_run_real_import_and_repeat_are_atomic_and_idempotent_without_prices_or_lessons(): void
    {
        Cache::put('public-site:revision', 'before-dry-run');
        $this->artisan('afiidah:import-catalogue', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, Program::count()); $this->assertSame(0, Category::count()); $this->assertSame(0, Department::count());
        $this->assertSame('before-dry-run', Cache::get('public-site:revision'));
        $this->assertDatabaseMissing('settings', ['key' => '_editor_lock']);
        $report = app(CatalogueImporter::class)->run(false);
        $this->assertSame(58, $report['created']); $this->assertSame(58, $report['approved_waitlist']);
        $this->assertSame(12, Category::count()); $this->assertSame(11, Department::count());
        $this->assertSame(8, Category::whereNull('parent_id')->count());
        $this->assertSame(4, Category::whereNotNull('parent_id')->count());
        foreach (Program::all() as $p) {
            $this->assertSame(ProgramState::Approved, $p->state); $this->assertTrue($p->waitlist_only);
            $this->assertNotNull($p->category_id); $this->assertNotEmpty($p->staff_notes['catalogue']['assessments_and_decisions']);
            $this->assertCount(4, $p->content['units']);
            $this->assertArrayNotHasKey('assessments_and_decisions', $p->content);
            $this->assertArrayNotHasKey('catalogue_baseline', $p->toArray());
        }
        foreach (['plans', 'cohorts', 'lessons', 'enrollments'] as $table) $this->assertSame(0, DB::table($table)->count());
        $repeat = app(CatalogueImporter::class)->run(false);
        $this->assertSame(0, $repeat['created']); $this->assertSame(0, $repeat['updated']); $this->assertSame(58, $repeat['unchanged']);
        $this->assertSame(0, $repeat['categories_created']); $this->assertSame(0, $repeat['categories_updated']);
        $this->assertSame([], $repeat['state_conflicts']);
    }

    public function test_preserves_admin_fields_state_translations_and_unit_lessons_on_repeat(): void
    {
        app(CatalogueImporter::class)->run(false);
        $p = Program::where('code', 'AR00')->firstOrFail();
        $p->update(['summary' => ['ar' => 'Owner hand edit', 'en' => 'Reviewed English'], 'content' => array_replace_recursive($p->content, ['units' => [0 => ['title' => 'Owner unit', 'summary' => 'Owner summary', 'lessons' => [['title' => 'Kept lesson', 'content' => 'Kept body']]]]])]);
        $p->transitionTo(ProgramState::RegistrationOpen); $p->waitlist_only = false; $p->save();
        $category = $p->category; $category->update(['colour' => '#123456', 'show_on_home' => false, 'name' => ['ar' => 'Owner category']]);
        $report = app(CatalogueImporter::class)->run(false);
        $this->assertSame(0, $report['updated']); $this->assertSame(0, $report['categories_updated']);
        $this->assertContains('AR00', $report['state_conflicts']); $this->assertContains('AR00:summary.ar', $report['preserved_fields']);
        $p->refresh(); $this->assertSame('Owner hand edit', $p->getTranslation('summary', 'ar', false)); $this->assertSame('Reviewed English', $p->getTranslation('summary', 'en', false));
        $this->assertSame('Owner unit', $p->content['units'][0]['title']); $this->assertSame('Kept body', $p->content['units'][0]['lessons'][0]['content']);
        $this->assertSame(ProgramState::RegistrationOpen, $p->state); $this->assertFalse($p->waitlist_only); $this->assertSame('#123456', $category->fresh()->colour);
    }

    public function test_existing_department_bridge_and_handbook_drafts_are_upgraded_without_losing_lessons(): void
    {
        $path = base_path('../affidah/handbook/programs.json');
        if (! is_file($path)) $this->markTestSkipped('Optional legacy handbook fixture absent; runtime import uses committed hashes.');
        $this->artisan('afiidah:import-handbook', ['path' => $path])->assertSuccessful();
        $original = Program::where('code', 'QR03')->firstOrFail(); $dept = $original->department_id;
        $category = Category::where('department_id', $dept)->firstOrFail();
        $lessons = array_column($original->content['units'], 'lessons');
        // A separate edited draft must never be auto-approved or have its title overwritten.
        $edited = Program::where('code', 'AR01')->firstOrFail(); $edited->title = ['ar' => 'Owner title'];
        $content = $edited->content; $content['units'][0]['title'] = 'Owner unit structure'; $edited->content = $content; $edited->save();
        $report = app(CatalogueImporter::class)->run(false);
        $this->assertSame(6, $report['created']); $this->assertSame(57, $report['approved_waitlist']); $this->assertContains('AR01', $report['state_conflicts']);
        $original->refresh(); $this->assertSame($dept, $original->department_id); $this->assertSame($category->id, $original->category_id);
        $this->assertSame($lessons, array_column($original->content['units'], 'lessons')); $this->assertSame(ProgramState::Approved, $original->state);
        $this->assertNotNull($category->fresh()->parent_id); $this->assertSame(ProgramState::Draft, $edited->fresh()->state);
        $this->assertSame('Owner title', $edited->fresh()->getTranslation('title', 'ar', false));
        $this->assertArrayNotHasKey('summary', $edited->fresh()->content['units'][0]);
        $repeat = app(CatalogueImporter::class)->run(false);
        $this->assertSame(0, $repeat['updated']);
        $this->assertArrayNotHasKey('summary', $edited->fresh()->content['units'][0]);
    }

    public function test_mid_batch_constraint_failure_rolls_back_every_category_program_and_transition(): void
    {
        $department = Department::create(['slug' => 'collision-fixture', 'name' => ['en' => 'Fixture']]);
        $existing = Program::create(['code' => 'OTHER', 'slug' => 'aq01', 'department_id' => $department->id, 'title' => ['en' => 'Keep me']]);
        try {
            app(CatalogueImporter::class)->run(false);
            $this->fail('Expected duplicate slug rejection.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('UNIQUE', $e->getMessage());
        }
        $this->assertSame(1, Program::count()); $this->assertSame(1, Department::count()); $this->assertSame(0, Category::count());
        $this->assertSame('Keep me', $existing->fresh()->getTranslation('title', 'en', false));
        $this->assertSame(ProgramState::Draft, $existing->fresh()->state);
    }
}
