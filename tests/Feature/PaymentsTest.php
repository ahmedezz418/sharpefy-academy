<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\ProgramState;
use App\Enums\Role;
use App\Models\Cohort;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Program;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Payments\FakeGateway;
use App\Payments\GatewayEvent;
use App\Payments\InvalidWebhook;
use App\Payments\MollieGateway;
use App\Payments\PaymentManager;
use App\Payments\StripeGateway;
use App\Services\EnrollmentService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\SessionScheduler;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mollie\Api\MollieApiClient;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;

    private const URLS = ['success' => 'http://x/s', 'cancel' => 'http://x/c', 'webhook' => 'http://x/w'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DepartmentSeeder::class]);
        config([
            'payments.gateways.fake.enabled' => true,
            'payments.gateways.bank_transfer.iban' => 'FR7612345678901234567890123',
            'payments.gateways.bank_transfer.account_name' => 'Afiidah Academy',
        ]);
    }

    // ---- helpers ----------------------------------------------------------------------------

    private function user(Role $role, array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => ucfirst($role->value).uniqid(),
            'email' => $role->value.'-'.uniqid().'@example.test',
            'password' => 'correct-horse-battery',
        ]);
        $user->forceFill(['status' => 'approved'])->save();
        $user->assignRole($role->value);
        $this->enrollStaff($user);

        return $user;
    }

    /** A running circle with a priced plan and generated sessions. */
    private function cohort(?int $priceCents = 3900, int $capacity = 5): Cohort
    {
        $program = Program::create([
            'code' => 'P'.random_int(1000, 9999), 'slug' => 'p'.uniqid(), 'department_id' => Department::first()->id,
            'title' => ['ar' => 'برنامج', 'en' => 'Program', 'fr' => 'Programme'],
            'sessions_count' => 40, 'minutes_per_session' => 45, 'weeks' => 40,
        ]);
        $program->forceFill(['state' => ProgramState::RegistrationOpen])->save();
        $plan = $program->plans()->create(['name' => ['ar' => 'شهري', 'en' => 'Monthly'], 'price_cents' => $priceCents, 'sessions_per_month' => 4, 'group_size' => 6]);
        $cohort = $program->cohorts()->create([
            'name' => 'Circle', 'capacity' => $capacity, 'timezone' => 'Europe/Paris', 'weekdays' => [1],
            'start_time' => '18:00', 'start_date' => now()->addDays(2)->format('Y-m-d'), 'status' => 'planned', 'plan_id' => $plan->id,
        ]);
        app(SessionScheduler::class)->generate($cohort->load('program'));

        return $cohort;
    }

    /** Student enrols themselves: a pending seat plus its first invoice. */
    private function enrolled(Cohort $cohort, ?User $student = null): array
    {
        $student ??= $this->user(Role::Student);
        if($student->isChild())$cohort->update(['junior_only'=>true]);
        $enrollment = app(EnrollmentService::class)->enroll($cohort, $student, $student);

        return [$student, $enrollment, Invoice::where('enrollment_id', $enrollment->id)->first()];
    }

    private function pay(Invoice $invoice, string $gateway = 'fake'): Payment
    {
        return app(PaymentService::class)->start($invoice, $gateway, self::URLS);
    }

    private function event(Payment $payment, string $type = 'confirmed', ?int $amount = null, ?string $id = null): GatewayEvent
    {
        return new GatewayEvent($id ?? 'evt_'.uniqid(), $type, $payment->id, $amount ?? $payment->amount_cents, 'fake_'.$payment->id);
    }

    public function test_free_settlement_retries_and_stale_totals_cannot_create_an_extra_payment(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $stale = $invoice->replicate();
        $stale->id = $invoice->id;
        $invoice->forceFill(['amount_cents' => 0])->save();
        $service = app(PaymentService::class);
        $payment = $service->settleFree($invoice);
        $this->assertSame($payment->id, $service->settleFree($invoice)->id);
        $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
        try {
            $service->start($stale, 'fake', self::URLS);
            $this->fail('A stale invoice must not start another payment');
        } catch (ValidationException) {
            $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
        }
    }

    // ---- invoices ---------------------------------------------------------------------------

    public function test_enrolling_creates_an_invoice_for_the_circles_month_with_its_session_count(): void
    {
        $cohort = $this->cohort(3900);
        [$student, , $invoice] = $this->enrolled($cohort);

        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^AFI-\d{4}-000001$/', $invoice->number);
        $this->assertSame(3900, $invoice->amount_cents);
        $this->assertSame('open', $invoice->status);
        $this->assertSame($student->id, $invoice->user_id);
        $this->assertGreaterThan(0, $invoice->sessions_count);
        $this->assertSame('برنامج', $invoice->snapshot['program']['ar']);
        $this->assertSame($invoice->period_start->format('Y-m'), $invoice->period_end->format('Y-m'));
    }

    public function test_a_child_is_billed_to_the_guardian(): void
    {
        $guardian = $this->user(Role::Guardian);
        $child = $this->user(Role::Student, ['email' => null, 'username' => 'kid', 'guardian_id' => $guardian->id]);

        [, , $invoice] = $this->enrolled($this->cohort(), $child);

        $this->assertSame($guardian->id, $invoice->user_id);
        $this->assertSame($child->id, $invoice->student_id);
    }

    public function test_no_plan_or_no_price_means_no_invoice(): void
    {
        [, , $unpriced] = $this->enrolled($this->cohort(null));
        $this->assertNull($unpriced);

        $noPlan = $this->cohort();
        $noPlan->update(['plan_id' => null]);
        [, , $none] = $this->enrolled($noPlan);
        $this->assertNull($none);
    }

    public function test_invoice_numbers_are_sequential_and_never_repeat(): void
    {
        $cohort = $this->cohort();
        [, , $a] = $this->enrolled($cohort);
        [, , $b] = $this->enrolled($cohort);

        $this->assertSame(substr($a->number, 0, -6).'000001', $a->number);
        $this->assertSame(substr($b->number, 0, -6).'000002', $b->number);
        $this->assertCount(2, array_unique([$a->number, $b->number]));
    }

    public function test_one_invoice_per_enrolment_per_month(): void
    {
        [, $enrollment, $invoice] = $this->enrolled($this->cohort());

        $this->assertSame($invoice->id, app(InvoiceService::class)->createFor($enrollment)->id);
        $this->assertSame(1, Invoice::count());
    }

    // ---- payment life cycle -----------------------------------------------------------------

    public function test_a_verified_confirmation_pays_the_invoice_and_activates_the_seat_and_the_subscription(): void
    {
        [, $enrollment, $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);

        $this->assertSame(PaymentStatus::Processing, $payment->status);
        $this->assertNotNull($payment->checkout_url);
        $this->assertSame('open', $invoice->fresh()->status);   // starting a payment proves nothing
        $this->assertSame('pending', $enrollment->fresh()->status);

        $this->assertSame('processed', app(PaymentService::class)->handleEvent('fake', $this->event($payment)));

        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $enrollment->fresh()->status);
        $this->assertTrue(Subscription::where('enrollment_id', $enrollment->id)->where('status', 'active')->where('auto_renew', false)->exists());
    }

    public function test_the_same_webhook_delivered_twice_changes_nothing_the_second_time(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);
        $event = $this->event($payment, id: 'evt_same');
        $service = app(PaymentService::class);

        $this->assertSame('processed', $service->handleEvent('fake', $event));
        $this->assertSame('duplicate', $service->handleEvent('fake', $event));
        $this->assertSame(1, WebhookEvent::count());
        $this->assertSame(1, Subscription::count());
    }

    public function test_a_late_failure_cannot_undo_a_confirmed_payment_and_a_failed_one_cannot_be_revived(): void
    {
        $service = app(PaymentService::class);
        [, , $invoice] = $this->enrolled($this->cohort());
        $paid = $this->pay($invoice);
        $service->handleEvent('fake', $this->event($paid));
        $service->handleEvent('fake', $this->event($paid, 'failed'));
        $this->assertSame(PaymentStatus::Confirmed, $paid->fresh()->status);

        [, , $other] = $this->enrolled($this->cohort());
        $failed = $this->pay($other);
        $service->handleEvent('fake', $this->event($failed, 'failed'));
        $service->handleEvent('fake', $this->event($failed, 'confirmed'));
        $this->assertSame(PaymentStatus::Failed, $failed->fresh()->status);
        $this->assertSame('open', $other->fresh()->status);
    }

    public function test_an_amount_that_does_not_match_is_never_accepted(): void
    {
        [, $enrollment, $invoice] = $this->enrolled($this->cohort(3900));
        $payment = $this->pay($invoice);

        app(PaymentService::class)->handleEvent('fake', $this->event($payment, amount: 100));

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('amount_mismatch', $payment->fresh()->failure_reason);
        $this->assertSame('open', $invoice->fresh()->status);
        $this->assertSame('pending', $enrollment->fresh()->status);
    }

    public function test_an_event_for_an_unknown_payment_or_another_gateway_is_ignored(): void
    {
        $service = app(PaymentService::class);
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);

        $this->assertSame('ignored', $service->handleEvent('fake', new GatewayEvent('e1', 'confirmed', 99999, 3900)));
        $this->assertSame('ignored', $service->handleEvent('stripe', new GatewayEvent('e2', 'confirmed', $payment->id, 3900)));
        $this->assertSame(PaymentStatus::Processing, $payment->fresh()->status);
    }

    public function test_an_invoice_cannot_open_two_different_gateways_at_once(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $this->pay($invoice, 'fake');
        try {
            $this->pay($invoice, 'bank_transfer');
            $this->fail('A second active gateway must be refused');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('billing', $e->errors());
            $this->assertSame(1, Payment::count());
        }
    }

    public function test_pressing_pay_twice_resumes_the_same_attempt(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());

        $first = $this->pay($invoice);
        $second = $this->pay($invoice);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Payment::count());
    }

    public function test_a_paid_invoice_cannot_be_paid_again_and_a_double_payment_is_flagged(): void
    {
        $service = app(PaymentService::class);
        [, , $invoice] = $this->enrolled($this->cohort());
        $a = $this->pay($invoice, 'fake');
        // Legacy pre-007 attempts can still report money that arrived after another payment.
        // New checkouts cannot open a second gateway, but confirmed money must remain on record.
        $b = Payment::create(['invoice_id' => $invoice->id, 'gateway' => 'bank_transfer', 'amount_cents' => $invoice->amount_cents,
            'currency' => 'EUR', 'idempotency_key' => (string) Str::uuid()]);
        $b->forceFill(['status' => PaymentStatus::Processing])->save();

        $service->handleEvent('fake', $this->event($a));
        $service->confirmBankTransfer($b, $this->user(Role::Admin));

        $this->assertSame(PaymentStatus::Confirmed, $b->fresh()->status);
        $this->assertTrue($b->fresh()->meta['duplicate_payment']);
        $this->assertSame(1, Subscription::count());

        $this->expectException(ValidationException::class);
        $this->pay($invoice);
    }

    public function test_an_unavailable_gateway_cannot_be_used(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());

        $this->assertNotContains('stripe', app(PaymentManager::class)->available()); // enabled=false, no keys
        $this->expectException(ValidationException::class);
        $this->pay($invoice, 'stripe');
    }

    // ---- bank transfer ----------------------------------------------------------------------

    public function test_a_bank_transfer_shows_instructions_and_waits_for_an_admin(): void
    {
        [, $enrollment, $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice, 'bank_transfer');

        $this->assertNull($payment->checkout_url);
        $this->assertSame($invoice->number, $payment->meta['instructions']['reference']);
        $this->assertSame('pending', $enrollment->fresh()->status);

        $admin = $this->user(Role::Admin);
        $this->actingAs($this->user(Role::Student))->post("/admin/payments/{$payment->id}/confirm")->assertForbidden();
        $this->assertSame(PaymentStatus::Processing, $payment->fresh()->status);

        $this->actingAs($admin)->post("/admin/payments/{$payment->id}/confirm")->assertRedirect();
        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
        $this->assertSame($admin->id, $payment->fresh()->confirmed_by);
        $this->assertSame('active', $enrollment->fresh()->status);
    }

    public function test_confirming_by_hand_is_refused_for_card_gateways(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice, 'fake');

        $this->actingAs($this->user(Role::Admin))->post("/admin/payments/{$payment->id}/confirm")->assertSessionHasErrors('billing');
        $this->assertSame(PaymentStatus::Processing, $payment->fresh()->status);
    }

    public function test_an_admin_can_reject_a_transfer_that_never_arrived(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice, 'bank_transfer');

        $this->actingAs($this->user(Role::Admin))->post("/admin/payments/{$payment->id}/reject", ['reason' => 'no transfer'])->assertRedirect();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('open', $invoice->fresh()->status);
    }

    // ---- refunds ----------------------------------------------------------------------------

    public function test_partial_then_full_refund_and_never_more_than_was_paid(): void
    {
        $service = app(PaymentService::class);
        $admin = $this->user(Role::Admin);
        [, $enrollment, $invoice] = $this->enrolled($this->cohort(3900));
        $payment = $this->pay($invoice);
        $service->handleEvent('fake', $this->event($payment));

        $service->refund($payment, 1000, 'goodwill', $admin);
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->fresh()->status);
        $this->assertSame(1000, $payment->fresh()->refunded_cents);
        $this->assertSame('paid', $invoice->fresh()->status);

        try {
            $service->refund($payment, 3000, null, $admin); // only 2900 left
            $this->fail('Over-refund must be refused.');
        } catch (ValidationException) {
            $this->assertSame(1000, $payment->fresh()->refunded_cents);
        }

        $service->refund($payment, 2900, null, $admin);
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame('void', $invoice->fresh()->status);
        $this->assertSame('active', $enrollment->fresh()->status); // the seat is the admin's separate decision
        $this->assertSame(2, $payment->refunds()->count());
    }

    public function test_an_unpaid_payment_cannot_be_refunded(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);

        $this->expectException(ValidationException::class);
        app(PaymentService::class)->refund($payment, 100, null, $this->user(Role::Admin));
    }

    // ---- coupons and supported seats --------------------------------------------------------

    public function test_a_percentage_coupon_lowers_the_amount_and_counts_one_use(): void
    {
        [$student, , $invoice] = $this->enrolled($this->cohort(4000));
        Coupon::create(['code' => 'WELCOME25', 'percent_off' => 25, 'max_redemptions' => 5]);

        $this->actingAs($student)->post("/billing/{$invoice->id}/coupon", ['code' => 'welcome25'])->assertSessionDoesntHaveErrors();

        $invoice->refresh();
        $this->assertSame(1000, $invoice->discount_cents);
        $this->assertSame(3000, $invoice->amount_cents);
        $this->assertSame(4000, $invoice->subtotal_cents);
        $this->assertSame(1, Coupon::first()->redeemed_count);
    }

    public function test_a_supported_seat_covering_the_month_settles_it_without_a_gateway(): void
    {
        [$student, $enrollment, $invoice] = $this->enrolled($this->cohort(4000));
        Coupon::create(['code' => 'SEAT-1', 'kind' => 'supported_seat', 'percent_off' => 100, 'user_id' => $student->id, 'max_redemptions' => 1]);

        $this->actingAs($student)->post("/billing/{$invoice->id}/coupon", ['code' => 'SEAT-1'])->assertSessionDoesntHaveErrors();

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $enrollment->fresh()->status);
        $this->assertSame('coupon', Payment::first()->gateway);
        $this->assertSame(0, Payment::first()->amount_cents);
    }

    public function test_coupon_rules_expired_used_up_someone_elses_and_unknown(): void
    {
        [$student, , $invoice] = $this->enrolled($this->cohort(4000));
        $other = $this->user(Role::Student);
        Coupon::create(['code' => 'OLD', 'percent_off' => 10, 'valid_until' => now()->subDay()]);
        Coupon::create(['code' => 'ONCE', 'percent_off' => 10, 'max_redemptions' => 1])->forceFill(['redeemed_count' => 1])->save(); // the counter is not mass-assignable
        Coupon::create(['code' => 'THEIRS', 'percent_off' => 100, 'kind' => 'supported_seat', 'user_id' => $other->id]);
        Coupon::create(['code' => 'OFF', 'percent_off' => 10, 'active' => false]);
        $this->actingAs($student);

        foreach (['OLD', 'ONCE', 'THEIRS', 'OFF', 'NOPE'] as $code) {
            $this->post("/billing/{$invoice->id}/coupon", ['code' => $code]);
            $this->assertTrue(session('errors')?->has('billing') ?? false, "code {$code} was accepted");
        }
        $this->assertSame(4000, $invoice->fresh()->amount_cents);
        $this->assertNull($invoice->fresh()->coupon_id);
    }

    public function test_a_coupon_cannot_be_stacked_or_applied_mid_payment(): void
    {
        [$student, , $invoice] = $this->enrolled($this->cohort(4000));
        Coupon::create(['code' => 'A', 'percent_off' => 10]);
        Coupon::create(['code' => 'B', 'percent_off' => 50]);
        $this->actingAs($student);

        $this->post("/billing/{$invoice->id}/coupon", ['code' => 'A'])->assertSessionDoesntHaveErrors();
        $this->post("/billing/{$invoice->id}/coupon", ['code' => 'B'])->assertSessionHasErrors('billing');
        $this->assertSame(3600, $invoice->fresh()->amount_cents);

        $this->pay($invoice->fresh());
        [, , $second] = $this->enrolled($this->cohort(4000), $student);
        $this->pay($second);
        $this->post("/billing/{$second->id}/coupon", ['code' => 'B'])->assertSessionHasErrors('billing');
    }

    // ---- who may do what --------------------------------------------------------------------

    public function test_only_the_payer_sees_and_pays_an_invoice_and_a_guardian_pays_for_a_child(): void
    {
        $guardian = $this->user(Role::Guardian);
        $child = $this->user(Role::Student, ['email' => null, 'username' => 'kid2', 'guardian_id' => $guardian->id]);
        [, , $invoice] = $this->enrolled($this->cohort(), $child);

        $this->actingAs($this->user(Role::Student))->get("/billing/{$invoice->id}")->assertForbidden();
        $this->post("/billing/{$invoice->id}/pay", ['gateway' => 'fake'])->assertForbidden();
        $this->actingAs($child)->get("/billing/{$invoice->id}")->assertForbidden(); // a child never pays

        $this->actingAs($guardian)->get("/billing/{$invoice->id}")->assertOk()->assertSee($invoice->number);
        $this->actingAs($guardian)->get('/billing')->assertInertia(fn ($p) => $p->component('Learner/Billing')->has('invoices', 1));
    }

    public function test_paying_redirects_to_the_hosted_page_and_the_return_url_confirms_nothing(): void
    {
        [$student, , $invoice] = $this->enrolled($this->cohort());
        $this->actingAs($student);

        $response = $this->post("/billing/{$invoice->id}/pay", ['gateway' => 'fake'], ['X-Inertia' => 'true']);
        $response->assertStatus(409); // Inertia::location

        $this->get("/billing/{$invoice->id}/return")->assertRedirect('/billing');
        $this->assertSame('open', $invoice->fresh()->status); // coming back from the gateway is not a payment
    }

    public function test_admin_payment_screens_are_closed_to_everyone_else(): void
    {
        foreach ([Role::Student, Role::Guardian, Role::Teacher] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin/payments')->assertForbidden();
            $this->get('/admin/coupons')->assertForbidden();
            $this->post('/admin/coupons', ['code' => 'X1X', 'kind' => 'promo', 'percent_off' => 10])->assertForbidden();
        }
    }

    public function test_an_admin_sets_a_price_and_assigns_the_plan_to_a_circle(): void
    {
        $this->actingAs($this->user(Role::Admin));
        $cohort = $this->cohort(null);
        $plan = $cohort->plan;

        $this->put("/admin/plans/{$plan->id}", ['name' => ['ar' => 'شهري'], 'price' => '49.90', 'sessions_per_month' => 4, 'group_size' => 6])->assertRedirect();
        $this->assertSame(4990, $plan->fresh()->price_cents);

        $otherProgramPlan = $this->cohort()->plan;
        $this->put("/admin/cohorts/{$cohort->id}/plan", ['plan_id' => $otherProgramPlan->id])->assertStatus(422);
    }

    // ---- webhooks over HTTP -----------------------------------------------------------------

    public function test_the_webhook_endpoint_rejects_a_forged_message_and_accepts_a_signed_one(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);

        $this->postJson('/webhooks/fake', ['id' => 'x', 'type' => 'confirmed', 'payment_id' => $payment->id, 'amount_cents' => 3900],
            ['X-Fake-Signature' => 'forged'])->assertStatus(400);
        $this->assertSame(PaymentStatus::Processing, $payment->fresh()->status);

        $body = json_encode(['id' => 'evt_ok', 'type' => 'confirmed', 'payment_id' => $payment->id, 'amount_cents' => 3900]);
        $this->call('POST', '/webhooks/fake', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FAKE_SIGNATURE' => FakeGateway::sign($body)], $body)->assertOk();
        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
    }

    public function test_webhooks_for_unknown_or_disabled_gateways_are_404(): void
    {
        $this->postJson('/webhooks/nope', [])->assertNotFound();
        $this->postJson('/webhooks/stripe', [])->assertNotFound(); // disabled
    }

    public function test_the_fake_checkout_page_needs_a_signed_link(): void
    {
        [, , $invoice] = $this->enrolled($this->cohort());
        $payment = $this->pay($invoice);

        $this->get("/payments/fake/{$payment->id}")->assertForbidden();
        $this->get($payment->checkout_url)->assertOk()->assertSee('Test checkout');

        $complete = URL::signedRoute('payments.fake.complete', ['payment' => $payment->id]);
        $this->actingAs($this->user(Role::Student))->post($complete, ['outcome' => 'confirmed'])->assertRedirect();
        $this->assertSame(PaymentStatus::Confirmed, $payment->fresh()->status);
    }

    public function test_the_fake_gateway_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->assertFalse(app(PaymentManager::class)->get('fake')->isAvailable());
    }

    // ---- real gateways, offline -------------------------------------------------------------

    private function stripe(): StripeGateway
    {
        return new StripeGateway(['enabled' => true, 'secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test']);
    }

    private function stripeRequest(array $event, ?string $secret = 'whsec_test'): Request
    {
        $payload = json_encode($event);
        $t = time();
        $request = Request::create('/webhooks/stripe', 'POST', [], [], [], [], $payload);
        $request->headers->set('Stripe-Signature', "t={$t},v1=".hash_hmac('sha256', "{$t}.{$payload}", (string) $secret));

        return $request;
    }

    private function stripeEvent(string $type, array $object, string $id = 'evt_1'): array
    {
        return ['id' => $id, 'object' => 'event', 'api_version' => '2025-01-01', 'type' => $type, 'data' => ['object' => $object]];
    }

    public function test_stripe_accepts_only_correctly_signed_messages(): void
    {
        $event = $this->stripeEvent('checkout.session.completed', ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'client_reference_id' => '7', 'amount_total' => 3900, 'payment_intent' => 'pi_1']);

        $parsed = $this->stripe()->parseWebhook($this->stripeRequest($event));
        $this->assertCount(1, $parsed);
        $this->assertSame(['confirmed', 7, 3900, 'cs_1', 'evt_1'], [$parsed[0]->type, $parsed[0]->paymentId, $parsed[0]->amountCents, $parsed[0]->externalId, $parsed[0]->id]);
        $this->assertSame('pi_1', $parsed[0]->meta['payment_intent']);

        $this->expectException(InvalidWebhook::class);
        $this->stripe()->parseWebhook($this->stripeRequest($event, 'whsec_attacker'));
    }

    public function test_stripe_does_not_treat_an_unpaid_session_as_money_and_maps_failures_and_expiry(): void
    {
        $base = ['id' => 'cs_2', 'object' => 'checkout.session', 'client_reference_id' => '9', 'amount_total' => 100];

        $unpaid = $this->stripe()->parseWebhook($this->stripeRequest($this->stripeEvent('checkout.session.completed', $base + ['payment_status' => 'unpaid'])));
        $this->assertSame([], $unpaid);

        $this->assertSame('failed', $this->stripe()->parseWebhook($this->stripeRequest($this->stripeEvent('checkout.session.async_payment_failed', $base + ['payment_status' => 'unpaid'])))[0]->type);
        $this->assertSame('cancelled', $this->stripe()->parseWebhook($this->stripeRequest($this->stripeEvent('checkout.session.expired', $base + ['payment_status' => 'unpaid'])))[0]->type);
        $this->assertSame([], $this->stripe()->parseWebhook($this->stripeRequest($this->stripeEvent('customer.created', ['id' => 'cus_1', 'object' => 'customer']))));
    }

    public function test_stripe_is_available_only_when_enabled_and_fully_configured(): void
    {
        $this->assertFalse((new StripeGateway(['enabled' => true, 'secret' => 'sk']))->isAvailable());
        $this->assertFalse((new StripeGateway(['enabled' => false, 'secret' => 'sk', 'webhook_secret' => 'wh']))->isAvailable());
        $this->assertTrue($this->stripe()->isAvailable());
    }

    public function test_mollie_trusts_only_what_the_api_says_not_the_webhook_body(): void
    {
        $remote = new class
        {
            public $payments;

            public function __construct()
            {
                $this->payments = new class
                {
                    public function get(string $id)
                    {
                        return new class($id)
                        {
                            public $metadata;

                            public $amount;

                            public function __construct(public string $id)
                            {
                                $this->metadata = (object) ['payment_id' => 5];
                                $this->amount = (object) ['value' => '39.00', 'currency' => 'EUR'];
                            }

                            public function isPaid()
                            {
                                return true;
                            }

                            public function isFailed()
                            {
                                return false;
                            }

                            public function isCanceled()
                            {
                                return false;
                            }

                            public function isExpired()
                            {
                                return false;
                            }
                        };
                    }
                };
            }
        };

        $gateway = new class(['enabled' => true, 'key' => 'test_x'], $remote) extends MollieGateway
        {
            public function __construct(array $config, private object $remote)
            {
                parent::__construct($config);
            }

            protected function client(): MollieApiClient
            {
                return new class($this->remote) extends MollieApiClient
                {
                    public function __construct(private object $remote) {}

                    public function __get($name)
                    {
                        return $name === 'payments' ? $this->remote->payments : null;
                    }
                };
            }
        };

        $events = $gateway->parseWebhook(Request::create('/webhooks/mollie', 'POST', ['id' => 'tr_abc123']));
        $this->assertSame(['confirmed', 5, 3900, 'tr_abc123|confirmed'], [$events[0]->type, $events[0]->paymentId, $events[0]->amountCents, $events[0]->id]);

        $this->expectException(InvalidWebhook::class);
        $gateway->parseWebhook(Request::create('/webhooks/mollie', 'POST', ['id' => "tr_x'; DROP"]));
    }

    // ---- monthly billing --------------------------------------------------------------------

    public function test_the_monthly_command_invoices_next_month_once_and_skips_empty_months(): void
    {
        $cohort = $this->cohort(3900);
        [, $enrollment, $invoice] = $this->enrolled($cohort);
        app(PaymentService::class)->handleEvent('fake', $this->event($this->pay($invoice)));
        $next = now()->addMonthNoOverflow();

        $this->artisan('afiidah:bill-subscriptions', ['--month' => $next->format('Y-m')])->assertSuccessful();
        $created = Invoice::where('enrollment_id', $enrollment->id)->whereDate('period_start', $next->copy()->startOfMonth()->toDateString())->first();
        $this->assertNotNull($created);
        $this->assertGreaterThan(0, $created->sessions_count);
        $this->assertSame('open', $created->status);

        $this->artisan('afiidah:bill-subscriptions', ['--month' => $next->format('Y-m')])->assertSuccessful();
        $this->assertSame(2, Invoice::where('enrollment_id', $enrollment->id)->count()); // re-running adds nothing

        $before = Invoice::count();
        $this->artisan('afiidah:bill-subscriptions', ['--month' => now()->addYears(5)->format('Y-m')])->assertSuccessful(); // after the last session
        $this->assertSame($before, Invoice::count());
    }

    public function test_unpaid_or_cancelled_students_are_not_billed_again(): void
    {
        [, $enrollment, $invoice] = $this->enrolled($this->cohort());
        app(PaymentService::class)->handleEvent('fake', $this->event($this->pay($invoice)));
        Enrollment::whereKey($enrollment->id)->update(['status' => 'cancelled']);

        $before = Invoice::count();
        $this->artisan('afiidah:bill-subscriptions', ['--month' => now()->addMonthNoOverflow()->format('Y-m')])->assertSuccessful();
        $this->assertSame($before, Invoice::count());
    }
}
