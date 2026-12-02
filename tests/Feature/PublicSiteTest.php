<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Models\Certificate;
use App\Models\FormDefinition;
use App\Services\FormService;
use App\Support\PublicSite;
use Database\Seeders\FormSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TeachingCase;

class PublicSiteTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => 'https://academy.example.test', 'public-site.copy_approved' => false]);
        Cache::flush();
        $this->program->update(['title' => ['ar' => 'برنامج علني', 'en' => 'Public course', 'fr' => 'Cours public'], 'summary' => ['ar' => 'ملخص', 'en' => 'Public summary', 'fr' => 'Résumé'], 'description' => ['ar' => 'وصف', 'en' => 'Public description', 'fr' => 'Description']]);
    }

    public function test_pages_have_prefixed_locale_accessible_shell_and_no_vue(): void
    {
        $this->get('/')->assertRedirect('/ar');
        foreach (['ar' => 'rtl', 'en' => 'ltr', 'fr' => 'ltr'] as $locale => $dir) {
            foreach (PublicSite::PAGES as $page) {
                $response = $this->get('/'.$locale.($page === 'home' ? '' : '/'.$page));
                $response->assertOk()->assertSee('lang="'.$locale.'" dir="'.$dir.'"', false)->assertSee('hreflang="x-default"', false)->assertSee('id="content"', false)
                    ->assertDontSee('data-page=', false)->assertDontSee('resources/js/app.js')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee($this->student->email);
                $this->assertDoesNotMatchRegularExpression('/(?:public|state|weekday|programs|certificates)\.[a-z_]+/', strip_tags($response->getContent()));
            }
        }
        foreach (['/de', '/de/programs', '/ar/not-a-page'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_url_locale_wins_over_query_session_and_account_without_mutating_it(): void
    {
        $this->student->update(['locale' => 'ar']);
        $this->actingAs($this->student)->withSession(['locale' => 'fr'])->get('/en/about?lang=fr')->assertOk()->assertSee('lang="en" dir="ltr"', false)->assertHeader('X-Public-Cache', 'BYPASS');
        $this->assertSame('ar', $this->student->fresh()->locale);
        $this->get('/fr/about')->assertSee('https://academy.example.test/en/about', false)->assertSee('https://academy.example.test/ar/about', false);
    }

    public function test_only_listed_programs_and_public_columns_reach_any_public_screen(): void
    {
        $hidden = $this->program->replicate();
        $hidden->slug = 'private-draft';
        $hidden->code = 'DRAFT';
        $hidden->title = ['ar' => 'HIDDEN-DRAFT', 'en' => 'HIDDEN-DRAFT'];
        $hidden->save();
        $hidden->forceFill(['state' => ProgramState::Draft])->save();
        $this->program->update(['content' => ['secret' => 'HANDBOOK-ONLY'], 'staff_notes' => ['key' => 'SECRET-ANSWER-KEY']]);
        $this->lesson(['body' => '<p>PRIVATE-LESSON-BODY</p>']);
        $this->cohort->update(['name' => 'Published circle']);
        $this->cohort->replicate()->fill(['name' => 'CANCELLED-CIRCLE', 'status' => 'cancelled'])->save();
        foreach (['/en', '/en/programs', '/en/programs/test', '/en/pricing', '/en/teachers', '/sitemap.xml'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('HIDDEN-DRAFT')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('HANDBOOK-ONLY')->assertDontSee('PRIVATE-LESSON-BODY')->assertDontSee('CANCELLED-CIRCLE')->assertDontSee($this->teacher->email)->assertDontSee($this->student->email);
        }
        $this->get('/en/programs/private-draft')->assertNotFound();
        Cache::flush();
        $r = $this->get('/en/programs/test')->assertSee('Published circle')->assertSee('UTC')->assertSee('Available seats');
        $this->assertSame(1, $r->viewData('cohorts')->first()->seats_taken);
        $this->assertArrayNotHasKey('staff_notes', $r->viewData('program')->getAttributes());
        $this->assertArrayNotHasKey('content', $r->viewData('program')->getAttributes());
    }

    public function test_registration_states_home_open_only_and_draft_detail_disappears(): void
    {
        foreach ([ProgramState::RegistrationOpen, ProgramState::Full, ProgramState::Started] as $state) {
            $this->program->forceFill(['state' => $state])->save();
            $this->get('/en/programs/test')->assertOk();
            $this->get('/en/programs')->assertSee('Public course');
            if ($state !== ProgramState::RegistrationOpen) {
                $this->get('/en')->assertDontSee('Public course');
            }
        }
        foreach ([ProgramState::Draft, ProgramState::InReview, ProgramState::Approved, ProgramState::Closed, ProgramState::Archived] as $state) {
            $this->program->forceFill(['state' => $state])->save();
            $this->get('/en/programs/test')->assertNotFound();
            $this->get('/en/programs')->assertDontSee('Public course');
        }
    }

    public function test_prices_come_only_from_active_eur_priced_plans_of_listed_programs(): void
    {
        $this->get('/en/pricing')->assertSee('No prices have been approved');
        $plan = $this->program->plans()->create(['name' => ['ar' => 'خطة', 'en' => 'Approved test plan', 'fr' => 'Formule test'], 'price_cents' => 4321, 'currency' => 'EUR', 'sessions_per_month' => 4, 'group_size' => 5, 'active' => true]);
        foreach ([['name' => ['en' => 'NO-PRICE'], 'price_cents' => null], ['name' => ['en' => 'INACTIVE'], 'active' => false], ['name' => ['en' => 'NON-EUR'], 'currency' => 'USD']] as $attrs) {
            $p = $plan->replicate()->fill($attrs);
            $p->save();
        }
        foreach (['/en/pricing', '/en/programs/test'] as $url) {
            $this->get($url)->assertOk()->assertSee('43.21')->assertSee('Approved test plan')->assertDontSee('NO-PRICE')->assertDontSee('INACTIVE')->assertDontSee('NON-EUR');
        }
        $this->program->forceFill(['state' => ProgramState::Draft])->save();
        $this->get('/en/pricing')->assertDontSee('43.21');
    }

    public function test_guest_body_cache_is_locale_specific_invalidated_and_never_contains_tokens(): void
    {
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'MISS')->assertDontSee('_token');
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'HIT');
        $this->get('/fr/programs')->assertHeader('X-Public-Cache', 'MISS')->assertSee('Cours public');
        $this->program->update(['title' => ['en' => 'Changed public title']]);
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'MISS')->assertSee('Changed public title');
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'HIT');
        $this->cohort->update(['capacity' => 9]);
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'MISS');
        $this->cohort->enrollments()->first()->update(['status' => 'cancelled']);
        $response = $this->get('/en/programs/test')->assertHeader('X-Public-Cache', 'MISS');
        $this->assertSame(0, $response->viewData('cohorts')->first()->seats_taken);
        $this->get('/en/programs?q=public')->assertHeader('X-Public-Cache', 'BYPASS');
        $this->actingAs($this->student)->get('/en/programs')->assertHeader('X-Public-Cache', 'BYPASS')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_session_validation_errors_never_enter_the_shared_guest_cache(): void
    {
        $bag = new ViewErrorBag;
        $bag->put('default', new MessageBag(['q' => 'PRIVATE-VALIDATION-MESSAGE']));
        $this->withSession(['errors' => $bag, '_old_input' => ['code' => ['nested' => 'invalid']]])->get('/en/programs')->assertOk()->assertHeader('X-Public-Cache', 'BYPASS')->assertSee('PRIVATE-VALIDATION-MESSAGE');
        $this->get('/en/verify')->assertOk();
        $this->withSession(['errors' => null, '_old_input' => null])->get('/en/programs')->assertOk()->assertHeader('X-Public-Cache', 'MISS')->assertDontSee('PRIVATE-VALIDATION-MESSAGE');
        $this->get('/en/programs')->assertHeader('X-Public-Cache', 'HIT')->assertDontSee('PRIVATE-VALIDATION-MESSAGE');
    }

    public function test_plan_changes_and_deletions_bust_guest_prices_and_schema_cannot_execute_markup(): void
    {
        $p = $this->program->plans()->create(['name' => ['en' => 'Live plan'], 'price_cents' => 4321, 'currency' => 'EUR', 'sessions_per_month' => 4, 'group_size' => 5, 'active' => true]);
        $this->get('/en/pricing')->assertSee('43.21');
        $this->get('/en/pricing')->assertHeader('X-Public-Cache', 'HIT');
        $p->update(['price_cents' => 1234]);
        $this->get('/en/pricing')->assertHeader('X-Public-Cache', 'MISS')->assertSee('12.34')->assertDontSee('43.21');
        $p->delete();
        $this->get('/en/pricing')->assertHeader('X-Public-Cache', 'MISS')->assertDontSee('Live plan');
        $this->program->update(['summary' => ['en' => '</script><script>alert(1)</script>']]);
        $this->get('/en/programs/test')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('\\u003C/script\\u003E', false);
    }

    public function test_catalog_filters_and_pagination_validate_and_escape_search(): void
    {
        $this->get('/en/programs?q=not-found')->assertOk()->assertSee('No programs are available');
        $this->get('/en/programs?state=full')->assertDontSee('Public course');
        $this->getJson('/en/programs?state=draft')->assertUnprocessable()->assertJsonValidationErrors('state');
        $this->getJson('/en/programs?q[]=nested')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/en/programs?page=-1')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->get('/en/programs?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_contact_embeds_only_published_form_and_reuses_005_validation(): void
    {
        Queue::fake();
        $this->seed(FormSeeder::class);
        $this->get('/en/contact')->assertOk()->assertSee('This form is not available yet')->assertDontSee('public-form');
        $f = app(FormService::class)->save(FormDefinition::where('slug', 'contact')->firstOrFail(), ['slug' => 'contact', 'titles' => ['ar' => 'اتصال', 'en' => 'Contact test', 'fr' => 'Contact test'], 'fields' => [['key' => 'message', 'type' => 'text', 'labels' => ['ar' => 'الرسالة', 'en' => 'Message', 'fr' => 'Message'], 'required' => true]], 'status' => 'published']);
        $f->forceFill(['slug' => 'contact', 'kind' => 'contact'])->save();
        $this->get('/en/contact')->assertOk()->assertSee('action="/en/forms/contact"', false)->assertSee('name="_token"', false)->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/fr/forms/contact', ['revision' => $f->revision, 'answers' => ['unexpected' => 'ignored']])->assertSessionHasErrors('answers.message');
        $this->from('/fr/contact')->post('/fr/forms/contact', ['revision' => $f->revision, 'answers' => ['message' => 'Bonjour']])->assertRedirect('/fr/contact')->assertSessionHas('form_received');
        $this->assertDatabaseHas('form_submissions', ['form_definition_id' => $f->id]);
    }

    public function test_placement_stays_adult_only_and_has_no_cached_token_or_family_data(): void
    {
        Queue::fake();
        $this->seed(FormSeeder::class);
        $f = FormDefinition::where('slug', 'placement')->firstOrFail();
        $f->forceFill(['status' => 'published'])->save();
        $this->get('/en/placement')->assertOk()->assertSee('adult account')->assertDontSee('public-form');
        $this->post('/en/forms/placement')->assertRedirect('/login');
        $this->actingAs($this->student)->get('/fr/placement')->assertOk()->assertSee('public-form')->assertSee('action="/fr/forms/placement"', false)->assertHeader('Cache-Control', 'no-store, private');
        $child = $this->account('student', ['guardian_id' => $this->account('guardian')->id]);
        $this->actingAs($child)->get('/ar/placement')->assertForbidden();
        $this->post('/ar/forms/placement')->assertForbidden();
    }

    public function test_policies_are_editorial_checklists_in_staging_and_unavailable_in_production(): void
    {
        foreach (PublicSite::POLICIES as $policy) {
            $this->get('/en/policies/'.$policy)->assertOk()->assertSee('Pending legal review')->assertSee('noindex, nofollow');
        }
        $this->app->instance('env', 'production');
        $this->get('/ar/policies/privacy')->assertNotFound();
        $this->get('/en/policies/privacy')->assertNotFound();
        $this->get('/ar/about')->assertOk()->assertSee('نص معتمد من المالك')->assertDontSee('من هذا المعنى تنطلق');
        $this->get('/robots.txt')->assertSee('Disallow: /');
    }

    public function test_verification_is_minimal_uncached_and_revocation_is_immediate(): void
    {
        $code = str_repeat('A', 32);
        $c = new Certificate(['student_id' => $this->student->id, 'program_id' => $this->program->id, 'kind' => 'completion', 'details' => 'PRIVATE-GRADES']);
        $c->forceFill(['code' => $code, 'issued_at' => now(), 'issued_by' => $this->teacher->id])->save();
        foreach (['/en/verify/'.$code, '/ar/verify?code='.$code] as $url) {
            $this->get($url)->assertOk()->assertSee($code)->assertDontSee('PRIVATE-GRADES')->assertDontSee($this->student->name)->assertDontSee($this->student->email)->assertDontSee('Public course')->assertHeader('Cache-Control', 'no-store, private');
        }
        $c->forceFill(['revoked_at' => now()])->save();
        $this->get('/en/verify/'.$code)->assertSee('Revoked');
        $this->get('/en/verify/'.str_repeat('B', 32))->assertOk()->assertSee('No matching document');
        $this->get('/en/verify/bad-code')->assertNotFound();
        $this->getJson('/en/verify?code[]=nested')->assertUnprocessable();
    }

    public function test_seo_sitemap_structured_data_and_pwa_are_public_only(): void
    {
        $this->get('/en/programs/test')->assertSee('rel="canonical" href="https://academy.example.test/en/programs/test"', false)->assertSee('"@type":"Course"', false);
        $sitemap = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('https://academy.example.test/fr/programs/test', false)->assertDontSee('placement')->assertDontSee('/verify/')->assertDontSee('/policies/')->assertDontSee('/admin');
        $xml = simplexml_load_string($sitemap->getContent());
        $this->assertNotFalse($xml);
        $this->program->forceFill(['state' => ProgramState::Draft])->save();
        $this->get('/sitemap.xml')->assertDontSee('/programs/test');
        foreach (['ar', 'en', 'fr'] as $locale) {
            $this->get('/'.$locale.'/manifest.webmanifest')->assertOk()->assertJsonPath('start_url', '/'.$locale)->assertJsonPath('lang', $locale)->assertJsonPath('icons.1.sizes', '512x512');
            $offline = $this->get('/'.$locale.'/offline')->assertOk()->assertDontSee('csrf')->assertDontSee('Public course');
            // 014 requires the theme bootstrap offline too; no other script or runtime is allowed.
            $doc = new \DOMDocument;
            @$doc->loadHTML($offline->getContent());
            $scripts = $doc->getElementsByTagName('script');
            $this->assertSame(1, $scripts->length);
            $this->assertFalse($scripts->item(0)->hasAttribute('src'));
            $this->assertSame(\App\Support\Theme::bootstrapScript(), $scripts->item(0)->textContent);
        }
        $worker = file_get_contents(public_path('public-sw.js'));
        $this->assertStringNotContainsString('cache.put', $worker);
        $this->assertStringContainsString("event.request.method !== 'GET'", $worker);
        foreach ([192, 512] as $size) {
            $this->assertSame([$size, $size], array_slice(getimagesize(public_path('icons/app-'.$size.'.png')), 0, 2));
        }
    }
}
