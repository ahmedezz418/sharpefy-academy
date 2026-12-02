<?php

namespace Tests\Feature;

use App\Models\{Category, InstructorProfile};
use App\Services\{InstructorProfiles, PublicDiscoveryData};
use Illuminate\Support\Facades\Storage;
use Tests\TeachingCase;

class PlatformDiscoveryTest extends TeachingCase
{
    private function profile(): InstructorProfile
    {
        $p = app(InstructorProfiles::class)->save($this->teacher, ['slug' => 'approved-teacher', 'display_name' => 'Consented name', 'headline' => array_fill_keys(['ar','en','fr'], 'Headline'), 'bio' => array_fill_keys(['ar','en','fr'], 'Reviewed bio'),
            'specialties' => [Category::first()->id], 'languages' => ['en','ar'], 'country' => 'EG', 'city' => 'cairo', 'public_consent' => true]);
        return app(InstructorProfiles::class)->moderate($this->account('admin'), $p, 'approve');
    }
    public function test_instructor_discovery_uses_only_consented_approved_profiles_with_bounded_city_pins_and_no_accounts(): void
    {
        $p = $this->profile();
        $this->getJson('/en/instructors?city=cairo&language=en')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.display_name', 'Consented name')->assertDontSee($this->teacher->email)->assertDontSee('user_id')->assertDontSee('approved_by')->assertDontSee('SECRET-ANSWER-KEY');
        $this->getJson('/en/instructors/map?south=29&north=31&west=30&east=32')->assertOk()->assertJsonPath('pins.0.lat', 30.04)->assertJsonPath('truncated', false)->assertDontSee('user_id');
        $this->getJson('/en/instructors/map?south=10')->assertUnprocessable();
        $this->getJson('/en/instructors/approved-teacher')->assertOk()->assertJsonPath('instructor.slug', 'approved-teacher')->assertJsonPath('rating.count', 0)->assertDontSee('staff_notes')->assertDontSee($this->teacher->email);
        app(InstructorProfiles::class)->save($this->teacher, ['public_consent' => false]);
        $this->getJson('/en/instructors')->assertJsonCount(0, 'data');
        $this->getJson('/en/instructors/approved-teacher')->assertNotFound();
        $this->getJson('/en/instructors/map')->assertJsonCount(0, 'pins');
    }

    public function test_category_and_catalogue_filters_use_real_data_and_do_not_expose_drafts_or_notes(): void
    {
        $category = Category::first(); $this->program->update(['category_id' => $category->id, 'title' => ['ar' => 'Source', 'en' => 'Visible course'], 'level' => 'beginner', 'age_range' => 'adult']);
        $this->getJson('/en/categories/'.$category->slug)->assertOk()->assertJsonCount(1, 'programs.data')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text');
        $this->get('/en/programs?category_id='.$category->id.'&level=beginner&language=en')->assertOk()->assertViewHas('programs', fn ($p) => $p->count() === 1);
        $this->get('/en/programs?level=advanced')->assertViewHas('programs', fn ($p) => $p->count() === 0);
        $this->get('/en/programs?price=free')->assertViewHas('programs', fn ($p) => $p->count() === 0); // Null price is not free.
        $category->update(['active' => false]);
        $this->getJson('/en/categories/'.$category->slug)->assertNotFound();
    }

    public function test_public_free_preview_and_files_recheck_publication_and_never_reveal_locked_material(): void
    {
        $lesson = $this->lesson(['body' => '<p>Free lesson</p>']); $lesson->free_preview = true; $lesson->save();
        $private = $this->lesson(['body' => '<p>LOCKED LESSON</p>']);
        Storage::disk('learning')->put('preview.pdf', '%PDF-1.4 example');
        $f = $lesson->files()->create(['path' => 'preview.pdf', 'name' => 'safe.pdf', 'mime' => 'application/pdf', 'bytes' => 16]);
        $url = '/en/programs/'.$this->program->slug.'/preview/'.$lesson->id;
        $this->getJson($url)->assertOk()->assertSee('Free lesson')->assertDontSee('LOCKED LESSON')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('preview.pdf')->assertJsonMissingPath('staff_notes');
        $this->get($url.'/files/'.$f->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->getJson('/en/programs/'.$this->program->slug.'/preview/'.$private->id)->assertNotFound();
        $outline = app(PublicDiscoveryData::class)->curriculum($this->program);
        $this->assertArrayNotHasKey('body', $outline[1]);
        $lesson->free_preview = false; $lesson->save();
        $this->getJson($url)->assertNotFound(); $this->get($url.'/files/'.$f->id)->assertNotFound();
    }

    public function test_cover_and_studio_image_routes_are_separate_and_check_visibility_and_permissions(): void
    {
        Storage::disk('learning')->put('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jKp0AAAAASUVORK5CYII='));
        $this->program->forceFill(['cover_path' => 'cover.png', 'extras' => ['share_image_path' => 'cover.png']])->save();
        $this->get('/en/programs/'.$this->program->slug.'/cover')->assertOk();
        $url = '/admin/course-builder/'.$this->program->id.'/images/share_image';
        $this->actingAs($this->student)->getJson($url)->assertForbidden();
        $this->actingAs($this->account('admin'))->get($url)->assertOk();
        $this->program->forceFill(['state' => \App\Enums\ProgramState::Draft])->save();
        $this->get('/en/programs/'.$this->program->slug.'/cover')->assertNotFound();
    }
}
