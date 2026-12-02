<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\{Category, InstructorProfile};
use Illuminate\Support\Facades\Cache;
use Tests\TeachingCase;

class PublicPolishTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['public-site.copy_approved' => false]);
        Cache::flush();
    }

    public function test_editorial_notice_is_server_gated_to_staff_and_cannot_leak_through_guest_cache(): void
    {
        foreach (['ar', 'en', 'fr'] as $locale) {
            $staff = [$this->account('admin'), $this->account('super_admin')];
            $notice = __('public.draft_notice', [], $locale);
            $this->get('/'.$locale)->assertOk()->assertHeader('X-Public-Cache', 'MISS')->assertDontSee($notice);
            foreach ($staff as $user) {
                $this->actingAs($user)->get('/'.$locale)->assertOk()->assertHeader('X-Public-Cache', 'BYPASS')
                    ->assertHeader('Cache-Control', 'no-store, private')->assertSee($notice);
                auth()->forgetGuards();
                $this->get('/'.$locale)->assertOk()->assertHeader('X-Public-Cache', 'HIT')->assertDontSee($notice);
                Cache::flush();
                $this->actingAs($user)->get('/'.$locale)->assertOk()->assertSee($notice);
                auth()->forgetGuards();
                $this->get('/'.$locale)->assertHeader('X-Public-Cache', 'MISS')->assertDontSee($notice);
            }
            foreach ([$this->teacher, $this->student, $this->account('guardian'), $this->account('student', ['guardian_id' => $this->account('guardian')->id])] as $user) {
                $this->actingAs($user)->get('/'.$locale)->assertOk()->assertHeader('X-Public-Cache', 'BYPASS')->assertDontSee($notice);
            }
            auth()->forgetGuards();
            config(['public-site.copy_approved' => true]);
            $this->actingAs($staff[0])->get('/'.$locale)->assertDontSee($notice);
            auth()->forgetGuards();
            config(['public-site.copy_approved' => false]);
        }
    }

    public function test_home_uses_exact_locale_drafts_and_production_keeps_unapproved_marketing_private(): void
    {
        foreach (['ar', 'en', 'fr'] as $locale) {
            $response = $this->get('/'.$locale)->assertOk()->assertSee(__('public.hero_title', [], $locale))
                ->assertSee(__('public.home_about_body', [], $locale))->assertSee(__('public.slider_next', [], $locale))->assertDontSee('data-af-slider-toggle', false)
                ->assertSee(__('public.menu_open', [], $locale))->assertSee(__('public.start_action', [], $locale))
                ->assertSee('id="mobileDrawer"', false)->assertSee('type="module"', false)
                ->assertDontSee('id="testimonials"', false)->assertDontSee(__('public.verified_sanad', [], $locale))
                ->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text')->assertDontSee($this->student->email)->assertDontSee($this->teacher->email);
            $this->assertSame($locale === 'ar' ? 1 : 0, substr_count($response->getContent(), 'rel="preload" href="/fonts/TheYearofTheCamel-Regular.otf"'));
        }
        $this->app->instance('env', 'production');
        foreach (['ar', 'en', 'fr'] as $locale) {
            $this->get('/'.$locale)->assertOk()->assertSee(__('public.copy_pending', [], $locale))
                ->assertSee('noindex, nofollow')->assertDontSee(__('public.hero_title', [], $locale))
                ->assertDontSee(__('public.home_about_body', [], $locale))->assertDontSee('id="cr-title"', false);
        }
    }

    public function test_shared_home_cards_keep_actual_availability_and_exclude_private_records_and_material(): void
    {
        $category = Category::create(['slug' => 'polish', 'name' => ['ar' => 'تصنيف', 'en' => 'Subject', 'fr' => 'Domaine'], 'active' => true, 'show_on_home' => true]);
        Category::create(['slug' => 'missing-translation', 'name' => ['ar' => 'ARABIC-CATEGORY-ONLY'], 'active' => true, 'show_on_home' => true]);
        $this->program->update(['category_id' => $category->id, 'title' => ['ar' => 'برنامج علني', 'en' => 'Open program', 'fr' => 'Programme ouvert'], 'summary' => ['ar' => 'ملخص', 'en' => 'Summary', 'fr' => 'Résumé'], 'content' => ['secret' => 'PRIVATE-HANDBOOK'], 'staff_notes' => ['key' => 'SECRET-ANSWER-KEY']]);
        $waiting = $this->program->replicate();
        $waiting->fill(['code' => 'WAIT', 'slug' => 'waiting', 'title' => ['ar' => 'قريباً', 'en' => 'Upcoming program', 'fr' => 'Programme à venir'], 'waitlist_only' => true]);
        $waiting->forceFill(['state' => ProgramState::Approved])->save();
        $hidden = $this->program->replicate();
        $hidden->fill(['code' => 'HIDE', 'slug' => 'hidden-polish', 'title' => ['ar' => 'PRIVATE-DRAFT', 'en' => 'PRIVATE-DRAFT', 'fr' => 'PRIVATE-DRAFT']]);
        $hidden->forceFill(['state' => ProgramState::Draft])->save();
        $this->lesson(['body' => '<p>PRIVATE-LESSON-BODY</p>']);
        InstructorProfile::create(['user_id' => $this->teacher->id, 'slug' => 'unapproved-polish', 'display_name' => 'PRIVATE-TEACHER', 'bio' => ['en' => 'PRIVATE-BIO']]);
        foreach (['ar', 'en', 'fr'] as $locale) {
            $response = $this->get('/'.$locale)->assertOk()->assertSee('data-availability="registration_open"', false)
                ->assertSee('data-availability="coming_soon"', false)->assertSee(__('state.registration_open', [], $locale))
                ->assertSee(__('public.coming_soon', [], $locale))->assertSee('id="cat-sec-polish"', false);
            foreach (['PRIVATE-HANDBOOK', 'SECRET-ANSWER-KEY', 'PRIVATE-DRAFT', 'PRIVATE-LESSON-BODY', 'PRIVATE-TEACHER', 'PRIVATE-BIO', $this->student->email] as $secret) $response->assertDontSee($secret);
            if ($locale !== 'ar') $response->assertDontSee('ARABIC-CATEGORY-ONLY');
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($doc);
            $this->assertSame(4, $xpath->query('//*[@data-af-slider]')->length);
            $this->assertSame(0, $xpath->query('//*[@data-af-slider-toggle]')->length);
            $this->assertSame(4, $xpath->query('//*[@data-af-slider-prev]')->length);
            $this->assertSame(4, $xpath->query('//*[@data-af-slider-next]')->length);
            foreach ($xpath->query('//article[@data-availability="registration_open"]') as $card) {
                $this->assertStringNotContainsString(__('public.coming_soon', [], $locale), $card->textContent);
            }
        }
    }

    public function test_uploaded_cover_replaces_generated_art_without_exposing_storage_paths(): void
    {
        $this->program->forceFill(['cover_path' => 'private-upload-origin/example.webp'])->save();
        $response = $this->get('/en')->assertOk()->assertSee('/en/programs/test/cover', false)
            ->assertDontSee('private-upload-origin')->assertDontSee('af-cover-lattice');
        $this->assertStringContainsString('class="af-cover-photo"', $response->getContent());
    }

    public function test_creative_partial_is_integrated_and_its_absence_does_not_break_home(): void
    {
        $this->get('/en')->assertOk()->assertSee('id="cr-title"', false);
        $finder = app('view')->getFinder();
        $missing = \Mockery::mock($finder);
        $missing->shouldReceive('find')->with('public.partials.creative-section')->andThrow(new \InvalidArgumentException('Partial intentionally absent'));
        $missing->shouldReceive('find')->with(\Mockery::on(fn ($name) => $name !== 'public.partials.creative-section'))->andReturnUsing(fn ($name) => $finder->find($name));
        app('view')->setFinder($missing);
        Cache::flush();
        try {
            $this->get('/fr')->assertOk()->assertDontSee('id="cr-title"', false)->assertSee('id="journey"', false);
        } finally {
            app('view')->setFinder($finder);
        }
    }

    public function test_published_instructor_cards_use_consented_display_fields_without_account_names_or_blanket_credentials(): void
    {
        $this->teacher->update(['name' => 'PRIVATE-ACCOUNT-NAME']);
        $profile = new InstructorProfile(['user_id' => $this->teacher->id, 'slug' => 'consented-polish', 'display_name' => 'Consented display', 'headline' => ['en' => 'Reviewed headline']]);
        $profile->forceFill(['visibility' => 'public', 'public_consent' => true, 'approved_at' => now()])->save();
        $this->get('/en')->assertOk()->assertSee('Consented display')->assertSee('Reviewed headline')->assertDontSee('PRIVATE-ACCOUNT-NAME')
            ->assertDontSee($this->teacher->email)->assertDontSee(__('public.verified_sanad', [], 'en'));
        $profile->forceFill(['public_consent' => false])->save();
        $this->get('/en')->assertOk()->assertDontSee('Consented display')->assertDontSee('Reviewed headline');
    }
}
