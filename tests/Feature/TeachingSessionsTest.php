<?php

namespace Tests\Feature;

use App\Jobs\SyncMeeting;
use App\Meetings\MeetingManager;
use App\Meetings\ZoomProvider;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\LearningLog;
use App\Models\MeetingEvent;
use App\Services\AssignmentService;
use App\Services\EnrollmentService;
use App\Services\TeachingService;
use Illuminate\Support\Facades\Http;
use Tests\TeachingCase;

class TeachingSessionsTest extends TeachingCase
{
    private function makeSession(): ClassSession
    {
        $s = $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        (new SyncMeeting($s->id))->handle(app(MeetingManager::class));

        return $s->fresh();
    }

    public function test_fake_meeting_join_window_checks_seat_on_every_request(): void
    {
        $s = $this->makeSession();
        $this->assertSame('fake-'.$s->id, $s->meeting_id);
        $url = '/sessions/'.$s->id.'/join';
        $this->actingAs($this->student)->get($url)->assertForbidden();
        $this->get('/learning')->assertInertia(fn ($p) => $p->where('next.join_url', null));
        $this->travel(50)->minutes();
        $this->get($url)->assertRedirect($s->join_url);
        $this->get($s->join_url)->assertOk();
        $other = $this->account('student');
        $this->actingAs($other)->get($url)->assertForbidden();
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'paused']);
        $this->actingAs($this->student)->get($url)->assertForbidden();
        $this->travel(71)->minutes();
        $this->actingAs($this->teacher)->get($url)->assertForbidden();
    }

    public function test_meeting_reschedule_and_cancellation_are_local_with_the_fake(): void
    {
        Http::preventStrayRequests();
        $s = $this->makeSession();
        $this->actingAs($this->teacher)->post('/teaching/sessions/'.$s->id.'/schedule', ['starts_at' => now()->addDays(2)->toIso8601String(), 'ends_at' => now()->addDays(2)->addHour()->toIso8601String(), 'status' => 'cancelled'])->assertRedirect();
        (new SyncMeeting($s->id))->handle(app(MeetingManager::class));
        $this->assertNull($s->fresh()->join_url);
        Http::assertNothingSent();
    }

    public function test_verified_webhook_is_idempotent_rejects_replay_and_preserves_teacher_corrections(): void
    {
        $s = $this->makeSession();
        config(['meetings.providers.fake.secret' => 'local-test-secret']);
        $event = ['id' => 'evt-1', 'meeting_id' => $s->meeting_id, 'type' => 'joined', 'student_id' => $this->student->id, 'at' => now()->toIso8601String()];
        $this->postJson('/webhooks/meetings/fake', $event)->assertForbidden();
        $send = function ($data, $offset = 0) {
            $json = json_encode($data);
            $ts = (string) (now()->timestamp + $offset);

            return $this->call('POST', '/webhooks/meetings/fake', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_MEETING_TIMESTAMP' => $ts,
                'HTTP_X_MEETING_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$json, 'local-test-secret')], $json);
        };
        $send($event)->assertNoContent();
        $send($event)->assertNoContent();
        $this->assertSame(1, Attendance::count());
        $this->assertSame(1, MeetingEvent::count());
        app(TeachingService::class)->attendance($s, $this->student->id, 'excused');
        $send(array_replace($event, ['id' => 'evt-2', 'type' => 'left']))->assertNoContent();
        $this->assertSame('excused', Attendance::first()->status);
        $send(array_replace($event, ['id' => 'stale']), -600)->assertForbidden();
        $send(array_replace($event, ['id' => 'recording', 'type' => 'recording', 'recording_url' => 'https://example.test/recording']))->assertNoContent();
        $this->assertSame('https://example.test/recording', $s->fresh()->recording_url);
    }

    public function test_tracking_is_teacher_scoped_and_family_logs_never_include_classmates(): void
    {
        $s = $this->makeSession();
        $classmate = $this->account('student');
        app(EnrollmentService::class)->enroll($this->cohort, $classmate, asAdmin: true);
        $data = ['student_id' => $this->student->id, 'attendance' => 'present', 'topic' => 'Topic', 'task' => 'Task', 'note' => 'MY-PRIVATE-NOTE', 'review_date' => now()->addWeek()->toDateString()];
        $this->actingAs($this->account('teacher'))->post('/teaching/sessions/'.$s->id, $data)->assertForbidden();
        $this->actingAs($this->teacher)->post('/teaching/sessions/'.$s->id, $data)->assertRedirect();
        $this->post('/teaching/sessions/'.$s->id, $data)->assertRedirect();
        $this->assertSame(1, LearningLog::count());
        $this->post('/teaching/sessions/'.$s->id, array_replace($data, ['student_id' => $classmate->id, 'note' => 'CLASSMATE-PRIVATE']))->assertRedirect();
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $this->actingAs($guardian)->get('/learning?student_id='.$this->student->id)->assertOk()->assertSee('MY-PRIVATE-NOTE')->assertDontSee('CLASSMATE-PRIVATE')->assertDontSee('SECRET-ANSWER-KEY');
        $this->actingAs($this->student)->get('/learning')->assertSee('MY-PRIVATE-NOTE')->assertDontSee('CLASSMATE-PRIVATE')->assertDontSee('SECRET-ANSWER-KEY');
        $this->actingAs($this->account('guardian'))->get('/learning?student_id='.$this->student->id)->assertNotFound();
    }

    public function test_zoom_is_off_by_default_and_adapter_uses_only_mocked_oauth_and_api(): void
    {
        $this->assertFalse(config('meetings.providers.zoom.enabled'));
        Http::preventStrayRequests();
        Http::fake(['zoom.us/oauth/token' => Http::response(['access_token' => 'fake-token']),
            'api.zoom.us/v2/users/test-host/meetings' => Http::response(['id' => 12, 'join_url' => 'https://example.test/join']),
            'api.zoom.us/v2/meetings/12' => Http::response([], 204)]);
        $driver = new ZoomProvider(['account_id' => 'test', 'client_id' => 'test', 'client_secret' => 'test', 'host_id' => 'test-host', 'secret' => 'test']);
        $s = $this->makeSession();
        $s->meeting_id = null;
        $result = $driver->save($s);
        $this->assertSame('12', $result['meeting_id']);
        $s->forceFill($result);
        $driver->save($s);
        $driver->cancel($s);
        Http::assertSentCount(4);
    }

    public function test_zoom_webhook_signature_challenge_and_disabled_driver(): void
    {
        $this->postJson('/webhooks/meetings/zoom', ['event' => 'endpoint.url_validation', 'payload' => ['plainToken' => 'test']])->assertStatus(503);
        config(['meetings.providers.zoom' => ['class' => ZoomProvider::class, 'enabled' => true, 'account_id' => 'test', 'client_id' => 'test', 'client_secret' => 'test', 'host_id' => 'test', 'secret' => 'test']]);
        $json = json_encode(['event' => 'endpoint.url_validation', 'payload' => ['plainToken' => 'test']]);
        $ts = (string) now()->timestamp;
        $this->call('POST', '/webhooks/meetings/zoom', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_ZM_REQUEST_TIMESTAMP' => $ts,
            'HTTP_X_ZM_SIGNATURE' => 'v0='.hash_hmac('sha256', 'v0:'.$ts.':'.$json, 'test')], $json)
            ->assertOk()->assertJson(['plainToken' => 'test', 'encryptedToken' => hash_hmac('sha256', 'test', 'test')]);
        $this->postJson('/webhooks/meetings/zoom', ['event' => 'recording.completed', 'payload' => []])->assertForbidden();
    }

    public function test_attendance_and_recordings_are_visible_without_a_log_and_remain_family_scoped(): void
    {
        $s = $this->makeSession();
        app(TeachingService::class)->attendance($s, $this->student->id, 'present');
        $s->forceFill(['recording_url' => 'https://example.test/recording'])->saveQuietly();
        $this->actingAs($this->student)->get('/learning')->assertInertia(fn ($p) => $p->has('logs.data', 0)->has('attendance.data', 1)->where('attendance.data.0.status', 'present'));
        $this->get('/sessions/'.$s->id.'/recording')->assertRedirect('https://example.test/recording');
        $this->actingAs($this->account('student'))->get('/sessions/'.$s->id.'/recording')->assertForbidden();
    }

    public function test_guardian_cannot_use_a_suspended_childs_seat_for_learning_work_or_meetings(): void
    {
        $s = $this->makeSession();
        $this->lesson();
        $task = app(AssignmentService::class)->create($this->cohort, ['title' => 'Task', 'instructions' => 'Answer']);
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $this->student->forceFill(['status' => 'suspended'])->save();
        $this->travel(50)->minutes();
        $this->actingAs($guardian)->get('/learning?student_id='.$this->student->id)->assertOk()
            ->assertInertia(fn ($p) => $p->has('programs', 0)->has('assignments.data', 0)->where('next', null));
        $this->get('/work/'.$task->id.'?student_id='.$this->student->id)->assertForbidden();
        $this->get('/sessions/'.$s->id.'/join?student_id='.$this->student->id)->assertForbidden();
        $this->get($s->join_url)->assertForbidden();
        $this->get('/guardian')->assertInertia(fn ($p) => $p->where('next', null));

        // A sibling in the same circle must not grant a next-session link to a suspended or unpaid child.
        $active = $this->account('student', ['guardian_id' => $guardian->id]);
        $pending = $this->account('student', ['guardian_id' => $guardian->id]);
        app(EnrollmentService::class)->enroll($this->cohort, $active, asAdmin: true);
        app(EnrollmentService::class)->enroll($this->cohort, $pending);
        $this->get('/guardian')->assertInertia(fn ($p) => $p->has('enrollments', 3)
            ->where('enrollments.0.next', null)->where('enrollments.1.next.id', $s->id)->where('enrollments.2.next', null));
    }
}
