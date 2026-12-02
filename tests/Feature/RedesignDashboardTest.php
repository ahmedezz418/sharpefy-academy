<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Enrollment;
use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Models\Invoice;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\Submission;
use App\Services\DashboardStats;
use Illuminate\Support\Facades\Cache;
use Tests\TeachingCase;

class RedesignDashboardTest extends TeachingCase
{
    public function test_role_stats_are_scoped_cached_and_never_serialize_teacher_material(): void
    {
        $lesson = $this->lesson();
        Assignment::create(['cohort_id' => $this->cohort->id, 'title' => 'My task', 'instructions' => 'Private instructions', 'due_at' => now()->addDay()]);
        $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2), 'join_url' => 'SECRET-MEETING']);
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        foreach ([$this->student, $guardian, $this->teacher, $this->account('admin')] as $user) {
            $response = $this->actingAs($user)->getJson('/dashboard/stats')->assertOk();
            $response->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('SECRET-MEETING')->assertDontSee('Private instructions');
            $this->assertSame($user->role, $response->json('role'));
            $this->assertSame($response->json(), app(DashboardStats::class)->for($user));
        }
        $this->actingAs($this->student)->getJson('/dashboard/stats')->assertJsonPath('progress.total', 2)->assertJsonCount(1, 'tasks_due');
        $other = $this->account('student');
        $this->actingAs($other)->getJson('/dashboard/stats')->assertJsonCount(0, 'tasks_due')->assertJsonPath('next_session', null);
        $this->student->update(['guardian_id' => null]);
        $this->actingAs($guardian)->getJson('/dashboard/stats')->assertJsonCount(0, 'children');
        $this->cohort->update(['teacher_id' => null]);
        $this->actingAs($this->teacher)->getJson('/dashboard/stats')->assertJsonCount(0, 'class_progress');
        Cache::flush();
    }

    public function test_guest_pending_and_child_have_no_finance_stats(): void
    {
        $this->getJson('/dashboard/stats')->assertUnauthorized();
        $this->student->forceFill(['status' => 'pending'])->save();
        $this->actingAs($this->student)->getJson('/dashboard/stats')->assertRedirect('/login');
        $this->student->forceFill(['status' => 'approved', 'guardian_id' => $this->account('guardian')->id])->save();
        $this->actingAs($this->student)->getJson('/dashboard/stats')->assertOk()->assertJsonMissingPath('revenue')->assertJsonMissingPath('amount_due_cents');
    }

    public function test_confirmed_money_due_invoices_seat_holding_and_open_requests_match_existing_states(): void
    {
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $invoice = Invoice::create(['number' => 'TEST-008', 'user_id' => $guardian->id, 'student_id' => $this->student->id,
            'enrollment_id' => Enrollment::first()->id, 'period_start' => now()->startOfMonth(), 'period_end' => now()->endOfMonth(),
            'subtotal_cents' => 900, 'amount_cents' => 900, 'snapshot' => []]);
        foreach ([[150, now()->subDays(2)], [70, now()->subDays(10)], [999, null]] as $i => [$amount, $confirmed]) {
            $payment = Payment::create(['invoice_id' => $invoice->id, 'gateway' => 'bank_transfer', 'amount_cents' => $amount, 'idempotency_key' => '008-'.$i]);
            if ($confirmed) {
                $payment->forceFill(['status' => 'confirmed', 'confirmed_at' => $confirmed])->save();
            }
        }
        $form = FormDefinition::create(['slug' => '008-request', 'titles' => ['ar' => 'طلب'], 'fields' => []]);
        FormSubmission::create(['form_definition_id' => $form->id, 'answers' => [], 'schema_snapshot' => [], 'revision' => 1]);
        $this->actingAs($guardian)->getJson('/dashboard/stats')->assertJsonPath('invoices_due', 1)->assertJsonPath('amount_due_cents', 900);
        $admin = $this->account('admin');
        $this->actingAs($admin)->getJson('/dashboard/stats')->assertJsonPath('revenue.7.gross_confirmed_cents', 150)
            ->assertJsonPath('revenue.7.previous_cents', 70)->assertJsonPath('revenue.7.delta_cents', 80)
            ->assertJsonPath('revenue.30.gross_confirmed_cents', 220)->assertJsonPath('open_requests', 1)->assertJsonPath('awaiting_transfers', 1)
            ->assertJsonCount(30, 'revenue_series')->assertJsonPath('seats_filled', 1);
        $invoice->forceFill(['status' => 'paid'])->save();
        Cache::flush();
        $this->actingAs($guardian)->getJson('/dashboard/stats')->assertJsonPath('invoices_due', 0)->assertJsonPath('amount_due_cents', 0);
    }

    public function test_accepted_work_is_hidden_redo_remains_and_progress_ignores_removed_or_draft_lessons(): void
    {
        $lesson = $this->lesson();
        $draft = $this->lesson(['status' => 'draft']);
        foreach (['lesson-'.$lesson->id, 'lesson-'.$draft->id, 'lesson-999999'] as $key) {
            LessonProgress::create(['student_id' => $this->student->id, 'program_id' => $this->program->id, 'lesson_key' => $key, 'completed_at' => now()]);
        }
        foreach (['accepted', 'needs_redo', 'submitted'] as $status) {
            $assignment = Assignment::create(['cohort_id' => $this->cohort->id, 'title' => $status, 'instructions' => 'PRIVATE']);
            $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id]);
            $submission->forceFill(['status' => $status])->save();
        }
        $this->actingAs($this->student)->getJson('/dashboard/stats')->assertJsonPath('progress.completed', 1)->assertJsonPath('progress.total', 2)
            ->assertJsonCount(1, 'tasks_due')->assertJsonPath('tasks_due.0.title', 'needs_redo');
        $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);
        $this->actingAs($this->teacher)->getJson('/dashboard/stats')->assertJsonPath('attendance_to_mark', 1)->assertJsonPath('submissions_waiting', 1)
            ->assertJsonPath('class_progress.0.percent', 50);
    }
}
