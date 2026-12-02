<?php

namespace Tests\Feature;

use App\Communication\ChannelManager;
use App\Communication\MailChannel;
use App\Communication\TelegramChannel;
use App\Communication\WhatsAppChannel;
use App\Events\SubmissionReviewed;
use App\Jobs\DeliverMessage;
use App\Mail\PlatformMessage;
use App\Models\ConsentRecord;
use App\Models\Invoice;
use App\Models\Message;
use App\Payments\GatewayEvent;
use App\Services\AssignmentService;
use App\Services\CommunicationService;
use App\Services\EnrollmentService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\TeachingCase;

class CommunicationTest extends TeachingCase
{
    public function test_messages_are_queued_localized_and_isolated_with_no_teacher_material(): void
    {
        Queue::fake();
        Mail::fake();
        $this->student->update(['locale' => 'fr']);
        $m = app(CommunicationService::class)->send($this->student, 'feedback_ready', '/learning', 'feedback:1');
        $this->assertSame('fr', $m->locale);
        Queue::assertPushed(DeliverMessage::class);
        Mail::assertNothingSent();
        (new DeliverMessage($m->id))->handle(app(CommunicationService::class));
        Mail::assertSent(PlatformMessage::class);
        $this->actingAs($this->student)->get('/messages')->assertOk()->assertDontSee('SECRET-ANSWER-KEY');
        $this->actingAs($this->account('student'))->post('/messages/'.$m->id.'/read')->assertForbidden();
        $this->assertSame($m->id, app(CommunicationService::class)->send($this->student, 'feedback_ready', '/learning', 'feedback:1')->id);
    }

    public function test_guardian_routing_preferences_and_versioned_marketing_consent(): void
    {
        Queue::fake();
        Mail::fake();
        $g = $this->account('guardian', ['locale' => 'en']);
        $this->student->update(['guardian_id' => $g->id]);
        $m = app(CommunicationService::class)->send($this->student, 'seat_held', '/programs', 'seat:child');
        $this->assertSame($g->id, $m->user_id);
        $this->actingAs($g)->put('/messages/preferences', ['channels' => ['database'], 'marketing' => false, 'policy_version' => 'draft-005'])->assertSessionHasNoErrors();
        $this->assertSame(1, ConsentRecord::where('user_id', $g->id)->count());
        (new DeliverMessage($m->id))->handle(app(CommunicationService::class));
        Mail::assertNothingSent();
        $this->assertNull(app(CommunicationService::class)->send($g, 'feedback_ready', '/learning', 'marketing:1', true));
        $this->actingAs($this->student)->put('/messages/preferences', ['channels' => ['mail'], 'marketing' => true, 'policy_version' => 'draft-005'])->assertForbidden();
    }

    public function test_preferences_are_rechecked_after_queueing_and_failed_later_channels_preserve_progress(): void
    {
        Queue::fake();
        Mail::fake();
        $u = $this->account('student');
        $service = app(CommunicationService::class);
        $m = $service->send($u, 'feedback_ready', '/learning', 'optout:1');
        $service->preferences($u, ['channels' => [], 'marketing' => false]);
        $service->deliver($m->id);
        Mail::assertNothingSent();
        $this->assertNull($m->fresh()->in_app_at);
        $service->preferences($u, ['channels' => ['database', 'mail', 'telegram'], 'marketing' => false]);
        config(['communication.channels.telegram.enabled' => true]);
        try {
            $service->deliver($m->id);
            $this->fail('Unconfigured Telegram must fail');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('binding', $e->getMessage());
        }
        $this->assertSame(['database', 'mail'], $m->fresh()->delivered);
        Mail::assertSentCount(1);
        config(['communication.channels.telegram.enabled' => false]);
        $service->deliver($m->id);
        Mail::assertSentCount(1);
    }

    public function test_real_event_hooks_and_reminder_cron_are_idempotent(): void
    {
        Queue::fake();
        $admin = $this->account('admin');
        $pending = $this->account('student');
        $pending->forceFill(['status' => 'pending'])->save();
        $this->actingAs($admin)->post('/admin/users/'.$pending->id.'/approve')->assertRedirect();
        $this->post('/admin/users/'.$pending->id.'/reject', ['reason' => 'Internal'])->assertRedirect();
        $this->assertTrue(Message::where('user_id', $pending->id)->where('event', 'approved')->exists());
        $this->assertTrue(Message::where('user_id', $pending->id)->where('event', 'rejected')->exists());
        $plan = $this->program->plans()->create(['name' => ['ar' => 'خطة'], 'price_cents' => 1000, 'sessions_per_month' => 4, 'group_size' => 6]);
        $this->cohort->update(['plan_id' => $plan->id]);
        $student = $this->account('student');
        $enrollment = app(EnrollmentService::class)->enroll($this->cohort, $student, $student);
        $invoice = Invoice::where('enrollment_id', $enrollment->id)->firstOrFail();
        $this->assertTrue(Message::where('user_id', $student->id)->where('event', 'seat_held')->exists());
        $this->assertTrue(Message::where('user_id', $student->id)->where('event', 'invoice_due')->exists());
        config(['payments.gateways.fake.enabled' => true]);
        $payment = app(PaymentService::class)->start($invoice, 'fake', ['success' => 'http://local/s', 'cancel' => 'http://local/c', 'webhook' => 'http://local/w']);
        $this->assertFalse(Message::where('event', 'payment_received')->exists());
        $event = new GatewayEvent('005-payment', 'confirmed', $payment->id, 1000);
        app(PaymentService::class)->handleEvent('fake', $event);
        app(PaymentService::class)->handleEvent('fake', $event);
        $this->assertSame(1, Message::where('event', 'payment_received')->count());
        $session = $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->addMinutes(30), 'ends_at' => now()->addMinutes(75)]);
        $this->artisan('afiidah:session-reminders')->assertSuccessful();
        $this->artisan('afiidah:session-reminders')->assertSuccessful();
        $this->assertSame(2, Message::where('event', 'session_reminder')->count());
        $this->cohort->forceFill(['status' => 'cancelled'])->save();
        Message::where('event', 'session_reminder')->delete();
        $this->artisan('afiidah:session-reminders')->assertSuccessful();
        $this->assertSame(0, Message::where('event', 'session_reminder')->count());
    }

    public function test_configured_optional_channels_use_http_fakes_and_no_private_content(): void
    {
        Queue::fake();
        $u = $this->account('student', ['phone' => '+33123456789']);
        $m = app(CommunicationService::class)->send($u, 'feedback_ready', '/learning', 'optional:1');
        config(['communication.channels.whatsapp.enabled' => true, 'communication.whatsapp.token' => 'fake-token', 'communication.whatsapp.phone_id' => '123', 'communication.whatsapp.template' => 'account_update', 'communication.channels.telegram.enabled' => true, 'communication.telegram.token' => 'fake-token', 'communication.telegram.chat_ids.'.$u->id => 'test-chat']);
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'fake']]]), 'api.telegram.org/*' => Http::response(['ok' => true])]);
        app(WhatsAppChannel::class)->deliver($m);
        app(TelegramChannel::class)->deliver($m);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'graph.facebook.com') && $r['template']['name'] === 'account_update');
    }

    public function test_feedback_hook_routes_the_correct_child_and_rollbacks_do_not_leave_outbox_rows(): void
    {
        Queue::fake();
        $g = $this->account('guardian');
        $this->student->update(['guardian_id' => $g->id]);
        $assignment = app(AssignmentService::class)->create($this->cohort, ['title' => 'Task', 'instructions' => 'Read']);
        $submission = app(AssignmentService::class)->submit($assignment, $this->student, ['body' => 'Answer', 'audio' => false], null);
        event(new SubmissionReviewed($submission->id));
        $m = Message::where('event', 'feedback_ready')->firstOrFail();
        $this->assertSame($g->id, $m->user_id);
        $this->assertSame('/work/'.$assignment->id.'?student_id='.$this->student->id, $m->url);
        $this->actingAs($g)->get($m->url)->assertOk()->assertDontSee('SECRET-ANSWER-KEY');
        $before = Message::count();
        try {
            DB::transaction(function () {
                app(CommunicationService::class)->send($this->student, 'feedback_ready', '/learning', 'rollback:1');
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertSame($before, Message::count());
    }

    public function test_log_mail_transport_renders_localized_html_without_smtp(): void
    {
        Queue::fake();
        $user = $this->account('student', ['locale' => 'fr']);
        $m = app(CommunicationService::class)->send($user, 'feedback_ready', '/learning', 'log:1');
        $handler = new TestHandler;
        $logger = new Logger('mail-test', [$handler]);
        Log::shouldReceive('channel')->with('notification-test')->andReturn($logger);
        config(['mail.default' => 'log', 'mail.mailers.log.channel' => 'notification-test']);
        app(MailChannel::class)->deliver($m);
        $this->assertTrue($handler->hasDebugRecords());
        $text = $handler->getRecords()[0]['message'];
        $this->assertStringContainsString('lang="fr"', $text);
        $this->assertStringNotContainsString('SECRET-ANSWER-KEY', $text);
    }

    public function test_disabled_vendor_channels_never_call_http_and_can_be_replaced_by_fakes(): void
    {
        Http::preventStrayRequests();
        $manager = app(ChannelManager::class);
        $m = app(CommunicationService::class)->send($this->student, 'feedback_ready', '/learning', 'disabled:1');
        $manager->get('whatsapp')->deliver($m);
        $manager->get('telegram')->deliver($m);
        Http::assertNothingSent();
        $this->assertFalse($manager->enabled('whatsapp'));
        $this->assertFalse($manager->enabled('telegram'));
        $this->expectException(\InvalidArgumentException::class);
        $manager->get('unknown');
    }
}
