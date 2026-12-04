<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Invoice;
use App\Models\OrganizationRequest;
use App\Models\Program;
use App\Models\Setting;
use App\Payments\GatewayEvent;
use App\Services\AcademyLaunch;
use App\Services\LearningAccess;
use App\Services\OrganizationEntitlements;
use App\Services\PaymentService;
use Database\Seeders\SharpefyLaunchSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TeachingCase;

class SharpefyAssessmentTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SharpefyLaunchSeeder::class);
        Queue::fake();
        config(['payments.gateways.fake.enabled' => true]);
    }

    private function ready(string $code = 'DAI-GEN-I-F0001'): Program
    {
        $p = Program::where('code', $code)->firstOrFail();
        $p->lessons()->create(['position' => 1, 'title' => ['fr' => 'Leçon', 'en' => 'Lesson'], 'kind' => 'text', 'body' => 'Reviewed material'])->forceFill(['status' => 'published'])->save();
        $p->forceFill(['opening_at' => now()->subMinute(), 'content_approved_at' => now()])->save();
        Setting::updateOrCreate(['key' => 'academy_launch'], ['value' => ['force_open' => true]]);

        return $p->fresh();
    }

    private function pay(Invoice $invoice): void
    {
        $payment = app(PaymentService::class)->start($invoice, 'fake', ['success' => 'http://localhost/billing', 'cancel' => 'http://localhost/billing', 'webhook' => 'http://localhost/webhooks/fake']);
        $event = new GatewayEvent('purchase-'.$payment->id, 'confirmed', $payment->id, $payment->amount_cents, 'fake_'.$payment->id);
        app(PaymentService::class)->handleEvent('fake', $event);
        app(PaymentService::class)->handleEvent('fake', $event);
    }

    private function trial(): void
    {
        app(AcademyLaunch::class)->founder($this->student);
        $this->artisan('academy:tick');
    }

    public function test_programme_purchase_uses_server_price_and_only_verified_payment_grants_lifetime_access(): void
    {
        $p = $this->ready();
        $this->actingAs($this->student)->post('/academy/purchase/'.$p->code, ['price_cents' => 1])->assertRedirect('/billing');
        $invoice = Invoice::firstOrFail();
        $this->assertSame(2900, $invoice->amount_cents);
        $this->assertFalse(app(LearningAccess::class)->active($this->student, $p));
        $this->pay($invoice);
        $this->assertTrue(app(LearningAccess::class)->active($this->student, $p));
        $this->assertDatabaseCount('programme_purchases', 1);
        $this->get('/learning')->assertOk()->assertInertia(fn ($page) => $page->has('programs', 2)->where('programs.1.id', $p->id));
        $this->travel(2)->years();
        $this->assertTrue(app(LearningAccess::class)->active($this->student, $p));
        app(PaymentService::class)->refund($invoice->payments()->first(), 2900, 'Refund', $this->account('admin'));
        $this->assertFalse(app(LearningAccess::class)->active($this->student, $p));
    }

    public function test_insight_draws_twenty_hides_keys_and_awards_only_at_twelve_correct(): void
    {
        $p = $this->ready();
        $this->trial();
        for ($i = 0; $i < 40; $i++) {
            DB::table('insight_questions')->insert(['program_id' => $p->id, 'prompt' => json_encode(['fr' => 'Question '.$i, 'en' => 'Question '.$i]), 'options' => json_encode(['fr' => ['A', 'B', 'C', 'D'], 'en' => ['A', 'B', 'C', 'D']]), 'correct' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs($this->student)->post('/insight/start/'.$p->id)->assertRedirect();
        $attempt = DB::table('insight_attempts')->first();
        $questions = json_decode($attempt->questions, true);
        $this->assertCount(20, $questions);
        $this->get('/insight/'.$attempt->id)->assertOk()->assertDontSee('"correct"', false);
        $answers = [];
        foreach ($questions as $i => $q) {
            $answers[$q['id']] = $i < 12 ? 0 : 1;
        }
        $this->post('/insight/'.$attempt->id, ['answers' => $answers])->assertRedirect();
        $this->assertDatabaseHas('insight_attempts', ['id' => $attempt->id, 'score' => 12]);
        $this->assertDatabaseCount('certificates', 1);
        $this->post('/insight/'.$attempt->id, ['answers' => $answers])->assertStatus(409);
        $this->assertDatabaseCount('certificates', 1);
        $this->get('/passport')->assertOk()->assertSee('Sharpmark Insight');
        $certificate = Certificate::first();
        $this->get('/certificates/'.$certificate->id.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->account('student'))->get('/insight/'.$attempt->id)->assertNotFound();
    }

    public function test_failed_insight_attempt_requires_twenty_four_hours_before_retry(): void
    {
        $p = $this->ready();
        $this->trial();
        for ($i = 0; $i < 40; $i++) {
            DB::table('insight_questions')->insert(['program_id' => $p->id, 'prompt' => '{"fr":"Q","en":"Q"}', 'options' => '{"fr":["A","B","C","D"],"en":["A","B","C","D"]}', 'correct' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs($this->student)->post('/insight/start/'.$p->id);
        $attempt = DB::table('insight_attempts')->first();
        $answers = [];
        foreach (json_decode($attempt->questions, true) as $q) {
            $answers[$q['id']] = 1;
        }
        $this->post('/insight/'.$attempt->id, ['answers' => $answers])->assertRedirect();
        $this->assertDatabaseCount('certificates', 0);
        $this->post('/insight/start/'.$p->id)->assertStatus(409);
        $this->travel(25)->hours();
        $this->post('/insight/start/'.$p->id)->assertRedirect();
        $this->assertDatabaseCount('insight_attempts', 2);
    }

    public function test_organization_access_needs_member_acceptance_and_tenant_owner_cannot_manage_another_space(): void
    {
        $this->ready();
        $owner = $this->account('student');
        $org = OrganizationRequest::create(['user_id' => $owner->id, 'kind' => 'access', 'plan' => 'standard', 'organization' => 'Org', 'learners' => 1, 'monthly_cents' => 9900, 'free_months' => 1]);
        $org->forceFill(['status' => 'approved', 'approved_at' => now(), 'access_until' => now()->addMonth()])->save();
        $this->actingAs($owner)->post('/spaces/'.$org->id.'/members', ['email' => $this->student->email])->assertRedirect();
        $member = DB::table('academy_space_members')->first();
        $this->assertFalse(app(OrganizationEntitlements::class)->active($this->student));
        $this->actingAs($this->student)->post('/spaces/invitations/'.$member->id.'/accept')->assertRedirect();
        $this->assertTrue(app(OrganizationEntitlements::class)->active($this->student));
        $this->post('/spaces/'.$org->id.'/members',['email' => $owner->email])->assertForbidden();
    }
}
