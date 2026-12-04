<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Invoice;
use App\Payments\GatewayEvent;
use App\Services\BundleMemberships;
use App\Services\PaymentService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SharpefyLaunchSeeder;
use Tests\TeachingCase;

class SharpefyMembershipTest extends TeachingCase
{
    private function pay(Invoice $invoice): void
    {
        config(['payments.gateways.fake.enabled' => true]);
        $service = app(PaymentService::class);
        $payment = $service->start($invoice, 'fake', ['success' => 'http://localhost/billing', 'cancel' => 'http://localhost/billing', 'webhook' => 'http://localhost/webhooks/fake']);
        $event = new GatewayEvent('sharpefy-'.$payment->id, 'confirmed', $payment->id, $payment->amount_cents, 'fake_'.$payment->id);
        $service->handleEvent('fake', $event);
        $service->handleEvent('fake', $event);
    }

    public function test_lifetime_survives_years_but_refunds_still_revoke_access(): void
    {
        $service = app(BundleMemberships::class);
        $invoice = $service->invoice($this->student, 'pass_a_vie');
        $this->assertSame(39900, $invoice->amount_cents);
        $this->assertNull($service->current($this->student));
        $this->pay($invoice);
        $this->assertDatabaseCount('bundle_memberships', 1);
        $this->assertNull($service->current($this->student)->ends_at);
        $this->travel(10)->years();
        $this->assertNotNull($service->current($this->student));
        $this->actingAs($this->student)->get('/memberships')->assertOk()->assertSee(__('membership.lifetime'));
        app(PaymentService::class)->refund($invoice->payments()->first(), 39900, 'Refund', $this->account('admin'));
        $this->assertNull($service->current($this->student));
    }

    public function test_last_lifetime_place_is_reserved_and_voiding_it_releases_it(): void
    {
        config(['memberships.plans.pass_a_vie.seat_limit' => 1]);
        $invoice = app(BundleMemberships::class)->invoice($this->student, 'pass_a_vie');
        $other = $this->account('student');
        $this->actingAs($other)->post('/memberships/pass_a_vie/checkout')->assertStatus(409);
        $this->assertDatabaseCount('invoices', 1);
        $this->actingAs($this->student)->delete('/memberships/invoices/'.$invoice->id)->assertRedirect('/memberships');
        $this->actingAs($other)->post('/memberships/pass_a_vie/checkout')->assertRedirect('/billing');
    }

    public function test_annual_price_and_duration_are_server_controlled(): void
    {
        $this->actingAs($this->student)->post('/memberships/sharpefy_pass/checkout', ['cycle' => 'yearly', 'price_cents' => 1])->assertRedirect('/billing');
        $invoice = Invoice::first();
        $this->assertSame(12900, $invoice->amount_cents);
        $this->pay($invoice);
        $membership = app(BundleMemberships::class)->current($this->student);
        $this->assertTrue($membership->ends_at->equalTo($membership->starts_at->copy()->addYearNoOverflow()));
        $this->travel(32)->days();
        $this->assertNotNull(app(BundleMemberships::class)->current($this->student));
    }

    public function test_hub_pass_requires_a_launch_hub_and_never_unlocks_another_hub(): void
    {
        $dai = Department::where('slug', 'dai')->firstOrFail();
        $web = Department::where('slug', 'web')->firstOrFail();
        $this->program->forceFill(['department_id' => $dai->id, 'membership_tier' => 2])->save();
        $other = $this->program->replicate();
        $other->fill(['code' => 'OTHER', 'slug' => 'other', 'department_id' => $web->id])->save();
        $this->actingAs($this->student)->post('/memberships/pass_pole/checkout')->assertSessionHasErrors('department_id');
        $invoice = app(BundleMemberships::class)->invoice($this->student, 'pass_pole', 'monthly', $dai->id);
        $this->pay($invoice);
        $courses = app(BundleMemberships::class)->courses($this->student)->pluck('id');
        $this->assertTrue($courses->contains($this->program->id));
        $this->assertFalse($courses->contains($other->id));
    }

    public function test_hub_seed_is_idempotent_and_matches_the_client_registry(): void
    {
        $this->seed(DepartmentSeeder::class);
        $this->assertSame(['car', 'cld', 'cyb', 'dai', 'dsn', 'mkt', 'mob', 'ops', 'sas', 'trf', 'web'], Category::where('active', true)->orderBy('slug')->pluck('slug')->all());
        $this->seed(SharpefyLaunchSeeder::class);
        $this->get('/fr/hubs')->assertOk()->assertSee('MKT-STR-I-F0001')->assertSee('DSN-BRD-S-F0001')->assertSee('WEB-FE-S-F0001');
    }
}
