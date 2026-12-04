<?php

namespace Tests\Feature;

use App\Models\{User, Program, Department, Lesson, Invoice, BundleMembership};
use App\Services\{BundleMemberships, LearningAccess, PaymentService};
use App\Payments\GatewayEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundleMembershipTest extends TestCase
{
    use RefreshDatabase, \Tests\Support\StaffTwoFactor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([\Database\Seeders\RoleSeeder::class, \Database\Seeders\DepartmentSeeder::class]);
        config(['payments.gateways.fake.enabled' => true]);
    }
    private function user(string $role = 'student'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['status' => 'approved'])->save();
        $u->assignRole($role);
        $this->enrollStaff($u);
        return $u;
    }
    private function course(?int $tier, string $state = 'registration_open'): Program
    {
        $p = Program::create(['code' => uniqid('BM'), 'slug' => uniqid('bundle-'), 'department_id' => Department::first()->id,
            'title' => ['en' => 'Bundle course', 'ar' => 'دورة باقة'], 'sessions_count' => 4, 'minutes_per_session' => 45, 'weeks' => 4]);
        $p->forceFill(['membership_tier' => $tier, 'state' => $state])->save();
        return $p;
    }
    private function paid(User $u, string $key = 'sharpefy_pass'): array
    {
        $i = app(BundleMemberships::class)->invoice($u, $key);
        $p = app(PaymentService::class)->start($i, 'fake', ['success' => 'http://localhost/billing', 'cancel' => 'http://localhost/billing', 'webhook' => 'http://localhost/webhooks/fake']);
        $event = new GatewayEvent('bundle-'.$p->id, 'confirmed', $p->id, $p->amount_cents, 'fake_'.$p->id);
        app(PaymentService::class)->handleEvent('fake', $event);
        return [$i->fresh(), $p->fresh(), $event];
    }
    public function test_five_euro_prices_and_localized_guest_landing(): void
    {
        $this->assertSame([700, 1000, 1500, 2900, 39900], array_column(config('memberships.plans'), 'price_cents'));
        foreach (['en', 'fr'] as $locale) {
            $this->get('/'.$locale.'/pricing')->assertOk()->assertSee('€')->assertSee('7')->assertSee('15')->assertSee('399');
        }
        $this->post('/memberships/pass_insight/checkout')->assertRedirect('/login');
    }
    public function test_checkout_uses_server_price_is_idempotent_and_never_grants_access_from_return(): void
    {
        $u = $this->user(); $course = $this->course(1);
        $this->actingAs($u)->post('/memberships/pass_insight/checkout', ['price_cents' => 1, 'currency' => 'USD'])->assertRedirect('/billing');
        $this->post('/memberships/pass_insight/checkout')->assertRedirect('/billing');
        $this->assertDatabaseCount('invoices', 1);
        $i = Invoice::first(); $this->assertSame(700, $i->amount_cents); $this->assertSame('EUR', $i->currency);
        $this->get('/billing/'.$i->id.'/return')->assertRedirect('/billing');
        $this->assertFalse(app(LearningAccess::class)->active($u, $course));
        $this->assertDatabaseCount('bundle_memberships', 0);
        $this->post('/memberships/pass_pro/checkout')->assertStatus(409);
        $this->delete('/memberships/invoices/'.$i->id)->assertRedirect('/memberships');
        $this->post('/memberships/pass_pro/checkout')->assertRedirect('/billing');
    }
    public function test_verified_payment_unlocks_only_included_published_courses_and_duplicate_is_safe(): void
    {
        $u = $this->user(); $other = $this->user();
        $starter = $this->course(1); $plus = $this->course(2); $premium = $this->course(3); $outside = $this->course(null); $draft = $this->course(1, 'draft');
        [$invoice, $payment, $event] = $this->paid($u);
        app(PaymentService::class)->handleEvent('fake', $event);
        $this->assertDatabaseCount('bundle_memberships', 1);
        foreach ([$starter, $plus, $premium] as $p) $this->assertTrue(app(LearningAccess::class)->active($u, $p));
        foreach ([$outside, $draft] as $p) $this->assertFalse(app(LearningAccess::class)->active($u, $p));
        $this->assertFalse(app(LearningAccess::class)->active($other, $starter));
        $lesson = Lesson::create(['program_id' => $plus->id, 'position' => 1, 'title' => ['en' => 'Lesson'], 'kind' => 'text', 'body' => '<p>Course lesson</p>']);
        $lesson->forceFill(['status' => 'published'])->save();
        $this->assertTrue($u->can('view', $lesson));
        $lesson->forceFill(['status' => 'draft'])->save();
        $this->assertFalse($u->can('view', $lesson));
        $this->actingAs($u)->get('/learning')->assertOk()->assertInertia(fn ($page) => $page->component('Learner/Learning')->has('programs', 3));
        $this->get('/memberships')->assertOk()->assertSee(__('membership.active'));
        $this->actingAs($other)->get('/billing/'.$invoice->id)->assertForbidden();
    }
    public function test_expiration_revokes_access_and_allows_renewal(): void
    {
        $u = $this->user(); $course = $this->course(1); $this->paid($u, 'pass_insight');
        $this->travel(32)->days();
        $this->assertFalse(app(LearningAccess::class)->active($u, $course));
        $this->assertNull(app(BundleMemberships::class)->current($u));
        $invoice = app(BundleMemberships::class)->invoice($u, 'pass_insight');
        $this->assertSame('open', $invoice->status);
    }
    public function test_full_refund_and_suspension_remove_membership_access(): void
    {
        $u = $this->user(); $course = $this->course(1); [, $p] = $this->paid($u);
        $u->forceFill(['status' => 'suspended'])->save();
        $this->assertFalse(app(LearningAccess::class)->active($u, $course));
        $u->forceFill(['status' => 'approved'])->save();
        app(PaymentService::class)->refund($p, $p->amount_cents, 'test refund', $this->user('admin'));
        $this->assertFalse(app(LearningAccess::class)->active($u, $course));
    }
    public function test_student_cannot_assign_tiers_and_staff_assignment_does_not_open_drafts(): void
    {
        $u = $this->user(); $course = $this->course(null);
        $this->actingAs($u)->put('/admin/memberships/programs/'.$course->id, ['tier' => 1])->assertForbidden();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/memberships')->assertOk();
        $this->put('/admin/memberships/programs/'.$course->id, ['tier' => 2])->assertRedirect();
        $this->assertSame(2, $course->fresh()->membership_tier);
        $this->put('/admin/memberships/programs/'.$course->id, ['tier' => 9])->assertSessionHasErrors('tier');
        $this->put('/admin/memberships/programs/'.$course->id, ['tier' => null])->assertRedirect();
        $this->assertNull($course->fresh()->membership_tier);
    }
    public function test_unavailable_gateway_failed_payment_and_other_roles_do_not_unlock_access(): void
    {
        $u = $this->user(); $i = app(BundleMemberships::class)->invoice($u, 'pass_insight');
        $this->actingAs($u)->post('/billing/'.$i->id.'/pay', ['gateway' => 'stripe'])->assertSessionHasErrors('billing');
        $this->actingAs($this->user('teacher'))->post('/memberships/pass_insight/checkout')->assertForbidden();
        $this->actingAs($this->user('guardian'))->post('/memberships/pass_insight/checkout')->assertForbidden();
        $this->actingAs($u)->post('/memberships/invalid/checkout')->assertNotFound();
        $p = app(PaymentService::class)->start($i, 'fake', ['success' => 'http://localhost/billing', 'cancel' => 'http://localhost/billing', 'webhook' => 'http://localhost/webhooks/fake']);
        app(PaymentService::class)->handleEvent('fake', new GatewayEvent('fail', 'failed', $p->id, $p->amount_cents, 'fake_'.$p->id));
        $this->assertDatabaseCount('bundle_memberships', 0);
        $this->assertFalse(app(LearningAccess::class)->active($u, $this->course(1)));
    }
    public function test_another_user_cannot_discard_an_invoice_and_processing_payments_cannot_be_discarded(): void
    {
        $u = $this->user(); $other = $this->user();
        $i = app(BundleMemberships::class)->invoice($u, 'pass_insight');
        $this->actingAs($other)->delete('/memberships/invoices/'.$i->id)->assertForbidden();
        app(PaymentService::class)->start($i, 'fake', ['success' => 'http://localhost/billing', 'cancel' => 'http://localhost/billing', 'webhook' => 'http://localhost/webhooks/fake']);
        $this->actingAs($u)->delete('/memberships/invoices/'.$i->id)->assertStatus(409);
        $this->assertSame('open', $i->fresh()->status);
    }
    public function test_a_child_student_cannot_purchase_a_membership(): void
    {
        $guardian = $this->user('guardian');
        $child = $this->user();
        $child->forceFill(['guardian_id' => $guardian->id])->save();
        $this->actingAs($child)->post('/memberships/pass_insight/checkout')->assertForbidden();
        $this->assertDatabaseCount('invoices', 0);
    }

}
