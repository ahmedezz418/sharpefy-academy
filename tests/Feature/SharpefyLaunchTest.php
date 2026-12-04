<?php

namespace Tests\Feature;

use App\Models\CareerPath;
use App\Models\MiniBrief;
use App\Models\Program;
use App\Models\Setting;
use App\Models\Specialty;
use App\Services\AcademyLaunch;
use App\Services\AiAgentReviewService;
use App\Services\BundleMemberships;
use App\Services\OrganizationOffers;
use Database\Seeders\SharpefyLaunchSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TeachingCase;

class SharpefyLaunchTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SharpefyLaunchSeeder::class);
        Queue::fake();
    }

    private function ready(): Program
    {
        $p = Program::where('code', 'DAI-GEN-I-F0001')->firstOrFail();
        $p->lessons()->create(['position' => 1, 'title' => ['fr' => 'Leçon', 'en' => 'Lesson'], 'kind' => 'text', 'body' => 'Test content'])->forceFill(['status' => 'published'])->save();
        $p->forceFill(['opening_at' => now()->subMinute(), 'content_approved_at' => now()])->save();
        Setting::updateOrCreate(['key' => 'academy_launch'], ['value' => ['force_open' => true, 'opening_date' => '2026-12-26T00:00:00+00:00']]);

        return $p->fresh();
    }

    public function test_registry_is_complete_idempotent_and_preserves_editorial_work(): void
    {
        $this->assertSame(45, Specialty::count());
        $this->assertSame(15, Program::whereNotNull('programme_type')->count());
        $this->assertSame(23, CareerPath::count());
        $p = Program::where('code', 'DAI-GEN-I-F0001')->first();
        $p->title = ['fr' => 'Version relue', 'en' => 'Reviewed'];
        $p->save();
        $this->seed(SharpefyLaunchSeeder::class);
        $this->assertSame('Reviewed', $p->fresh()->getTranslation('title', 'en', false));
        $this->assertSame(21120, CareerPath::where('code', 'DAI-AUT-C-E0001')->first()->priceCents());
    }

    public function test_public_pages_are_fr_en_and_never_advertise_unsupported_accreditation(): void
    {
        foreach (['fr', 'en'] as $locale) {
            foreach (['', 'hubs', 'method', 'mini-briefs', 'founders', 'truth', 'team', 'pricing', 'about', 'faq', 'contact'] as $page) {
                $this->get('/'.$locale.($page ? '/'.$page : ''))->assertOk()->assertDontSee('UK-Accredited')->assertDontSee('Sharpefy Learning Academy')->assertDontSee('10,000+');
            }
        }
        $this->get('/ar')->assertRedirect('/fr');
        $this->get('/ar/pricing')->assertRedirect('/fr');
    }

    public function test_opening_date_alone_never_opens_empty_or_unreviewed_programmes(): void
    {
        $p = Program::where('code', 'DAI-GEN-I-F0001')->first();
        $this->travelTo(now()->setDate(2026, 12, 27));
        $this->assertFalse(app(AcademyLaunch::class)->programmeOpen($p));
        $this->artisan('academy:tick')->assertExitCode(0);
        $this->assertSame('draft', $p->fresh()->state->value);
        $p = $this->ready();
        $this->assertTrue(app(AcademyLaunch::class)->programmeOpen($p));
        $this->artisan('academy:tick')->assertExitCode(0);
        $this->assertSame('registration_open', $p->fresh()->state->value);
    }

    public function test_founder_numbers_are_idempotent_cap_is_enforced_and_trial_starts_when_content_opens(): void
    {
        $service = app(AcademyLaunch::class);
        $seat = $service->founder($this->student);
        $this->assertSame(1, $seat->number);
        $this->assertSame(1, $service->founder($this->student)->number);
        $this->artisan('academy:tick');
        $this->assertNull($seat->fresh()->activated_at);
        $this->ready();
        $this->artisan('academy:tick');
        $this->assertNotNull($seat->fresh()->activated_at);
        $this->assertTrue(app(BundleMemberships::class)->courses($this->student)->where('code', 'DAI-GEN-I-F0001')->exists());
        $this->actingAs($this->student)->post('/academy/founders/cancel')->assertRedirect();
        $this->assertFalse(app(BundleMemberships::class)->courses($this->student)->where('code', 'DAI-GEN-I-F0001')->exists());
        config(['academy.founder_cap' => 1]);
        $this->actingAs($this->account('student'))->post('/academy/founders', ['consent' => 1])->assertStatus(409);
    }

    public function test_mini_brief_is_private_and_draft_feedback_is_not_published(): void
    {
        $response = $this->post('/fr/mini-briefs', ['hub' => 'dai', 'first_name' => 'Test', 'email' => 'test@example.test', 'adult_or_parent' => 1, 'consent' => 1]);
        $response->assertRedirect();
        $url = $response->headers->get('Location');
        $brief = MiniBrief::firstOrFail();
        $this->get($url)->assertOk();
        $this->get('/fr/mini-briefs/'.$brief->id)->assertForbidden();
        $this->post($url, ['submission' => 'Here is my brief response without personal information.'])->assertRedirect();
        $brief->refresh();
        $this->assertNotNull($brief->review);
        $this->get($url)->assertOk()->assertDontSee($brief->review->ai_draft);
        $review = $brief->review;
        app(AiAgentReviewService::class)->approveAndSend($review, $this->account('admin'), 'A reviewed reply approved by the human team.');
        $this->get($url)->assertSee('A reviewed reply approved by the human team.');
        $this->post($url, ['submission' => 'Second attempt cannot overwrite the reviewed submission.'])->assertStatus(409);
        $this->assertNotSame('test@example.test', DB::table('mini_briefs')->value('email'));
    }

    public function test_billing_or_minor_submissions_never_call_the_ai(): void
    {
        Http::preventStrayRequests();
        $service = app(AiAgentReviewService::class);
        foreach (['Please refund my payment', 'J’ai 16 ans et je veux un retour'] as $text) {
            $r = $service->enqueueSubmission(null, 'Orion', $text);
            $this->assertSame('escalated_human', $r->status);
            $this->assertNull($r->ai_draft);
        }
    }

    public function test_non_staff_cannot_access_launch_controls_or_question_bank(): void
    {
        $this->actingAs($this->student)->get('/admin/academy-launch')->assertForbidden();
        $this->post('/admin/academy-launch/settings', ['opening_date' => '2026-12-01', 'force_open' => 1])->assertForbidden();
    }

    public function test_organization_pricing_is_server_calculated_and_impact_requires_proof(): void
    {
        $offers = app(OrganizationOffers::class);
        $this->assertSame(60300, $offers->quote('access', 'standard', 151)['cents']);
        $this->assertSame(27950, $offers->quote('space', 'standard', 501)['cents']);
        $this->actingAs($this->student)->post('/academy/organizations', ['kind' => 'access', 'plan' => 'standard', 'learners' => 15, 'organization' => 'Test org', 'impact' => 1])->assertSessionHasErrors('proof');
        $this->post('/academy/organizations', ['kind' => 'access', 'plan' => 'standard', 'learners' => 15, 'organization' => 'Test org', 'monthly_cents' => 1])->assertRedirect();
        $this->assertDatabaseHas('organization_requests',['monthly_cents' => 9900]);
    }
}
