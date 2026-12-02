<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Enrollment;
use App\Services\ExamService;
use Tests\TeachingCase;

class ExamsTest extends TeachingCase
{
    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    private function payload(): array
    {
        return ['cohort_id' => $this->cohort->id, 'title' => 'Exam fixture', 'instructions' => 'Read all questions', 'questions' => [
            ['prompt' => 'First question', 'options' => ['Alpha', 'Beta'], 'correct_index' => 0, 'points' => 2],
            ['prompt' => 'Second question', 'options' => ['Gamma', 'Delta'], 'correct_index' => 1, 'points' => 3],
        ]];
    }

    private function exam(string $status = 'draft'): Exam
    {
        $data = $this->payload();
        return Exam::create(['cohort_id' => $this->cohort->id, 'created_by' => $this->teacher->id,
            'title' => $data['title'], 'instructions' => $data['instructions'], 'status' => $status,
            'questions' => app(ExamService::class)->questions($data['questions'])]);
    }

    private function answers(Exam $exam): array
    {
        $q = $exam->questions;
        return [$q[0]['id'] => $q[0]['options'][0]['id'], $q[1]['id'] => $q[1]['options'][0]['id']];
    }

    public function test_teacher_builds_a_draft_and_controls_its_opening(): void
    {
        $this->actingAs($this->teacher)->post('/teaching/exams', $this->payload())->assertRedirect();
        $exam = Exam::firstOrFail();
        $this->assertSame('draft', $exam->status);
        $this->assertArrayNotHasKey('questions', $exam->toArray());
        $this->actingAs($this->student)->get('/exams/'.$exam->id)->assertForbidden();
        $this->get('/exams')->assertInertia(fn ($p) => $p->has('exams.data', 0));
        $this->actingAs($this->teacher)->post('/teaching/exams/'.$exam->id.'/state', ['status' => 'open'])->assertRedirect();
        $this->actingAs($this->student)->get('/exams/'.$exam->id)->assertOk()->assertInertia(fn ($p) => $p
            ->where('canTake', true)->has('questions', 2)->missing('questions.0.correct_option_id')->missing('questions.0.correct_index'));
    }

    public function test_teacher_cannot_manage_another_teachers_group_and_students_cannot_author(): void
    {
        $exam = $this->exam();
        $other = $this->account('teacher');
        $this->actingAs($other)->post('/teaching/exams', $this->payload())->assertNotFound();
        $this->post('/teaching/exams/'.$exam->id.'/state', ['status' => 'open'])->assertForbidden();
        $this->get('/teaching/exams/'.$exam->id.'/edit')->assertForbidden();
        $this->actingAs($this->student)->post('/teaching/exams', $this->payload())->assertForbidden();
        $this->actingAs($this->account('admin'))->get('/exams/'.$exam->id)->assertOk();
    }

    public function test_server_grades_once_and_never_accepts_client_scores(): void
    {
        $exam = $this->exam('open');
        $this->actingAs($this->student)->post('/exams/'.$exam->id.'/submit', ['answers' => $this->answers($exam), 'score' => 999])->assertRedirect();
        $attempt = ExamAttempt::firstOrFail();
        $this->assertSame(2, $attempt->score);
        $this->assertSame(5, $attempt->max_score);
        $answers = $this->answers($exam);
        $answers[$exam->questions[1]['id']] = $exam->questions[1]['correct_option_id'];
        $this->post('/exams/'.$exam->id.'/submit', ['answers' => $answers])->assertRedirect('/exams/'.$exam->id.'/results/'.$attempt->id);
        $this->assertSame(1, ExamAttempt::count());
        $this->assertSame(2, $attempt->fresh()->score);
        $this->get('/exams/'.$exam->id.'/results/'.$attempt->id)->assertOk()->assertInertia(fn ($p) => $p
            ->where('attempt.percentage', 40)->missing('attempt.review.0.correct_option_id'));
    }

    public function test_results_are_scoped_to_the_student_family_and_responsible_staff(): void
    {
        $exam = $this->exam('open');
        $attempt = app(ExamService::class)->submit($exam, $this->student, $this->answers($exam));
        $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id]);
        $url = '/exams/'.$exam->id.'/results/'.$attempt->id;
        foreach ([$this->student, $guardian, $this->teacher, $this->account('admin')] as $actor) {
            $this->actingAs($actor)->get($url)->assertOk();
        }
        foreach ([$this->account('student'), $this->account('guardian'), $this->account('teacher')] as $actor) {
            $this->actingAs($actor)->get($url)->assertForbidden();
        }
        $this->actingAs($guardian)->get('/exams/'.$exam->id)->assertInertia(fn ($p) => $p->has('questions', 0)->has('attempts.data', 1));
        $this->post('/exams/'.$exam->id.'/submit', ['answers' => $this->answers($exam)])->assertForbidden();
        $otherExam = $this->exam('open');
        $this->actingAs($this->student)->get('/exams/'.$otherExam->id.'/results/'.$attempt->id)->assertNotFound();
    }

    public function test_incomplete_or_foreign_answers_do_not_create_attempts(): void
    {
        $exam = $this->exam('open');
        $answers = $this->answers($exam);
        $this->actingAs($this->student)->postJson('/exams/'.$exam->id.'/submit', ['answers' => array_slice($answers, 0, 1, true)])->assertUnprocessable();
        $answers[$exam->questions[0]['id']] = 'foreign-option';
        $this->postJson('/exams/'.$exam->id.'/submit', ['answers' => $answers])->assertUnprocessable();
        $this->assertSame(0, ExamAttempt::count());
    }

    public function test_closed_exams_and_invalid_seats_cannot_be_submitted_but_old_results_remain(): void
    {
        $exam = $this->exam('open');
        $this->actingAs($this->teacher)->post('/teaching/exams/'.$exam->id.'/state', ['status' => 'closed'])->assertRedirect();
        $this->actingAs($this->student)->post('/exams/'.$exam->id.'/submit', ['answers' => $this->answers($exam)])->assertForbidden();
        $this->actingAs($this->teacher)->post('/teaching/exams/'.$exam->id.'/state', ['status' => 'open'])->assertRedirect();
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'paused']);
        $this->actingAs($this->student)->get('/exams/'.$exam->id)->assertForbidden();
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'active']);
        $attempt = app(ExamService::class)->submit($exam, $this->student, $this->answers($exam));
        Enrollment::where('student_id', $this->student->id)->update(['status' => 'completed']);
        $exam->update(['status' => 'closed']);
        $this->get('/exams/'.$exam->id.'/results/'.$attempt->id)->assertOk();
    }

    public function test_opening_freezes_question_edits_and_validation_rejects_bad_correct_indices(): void
    {
        $exam = $this->exam('open');
        $this->actingAs($this->teacher)->putJson('/teaching/exams/'.$exam->id, $this->payload())->assertUnprocessable();
        $payload = $this->payload(); $payload['questions'][0]['correct_index'] = [];
        $this->postJson('/teaching/exams', $payload)->assertUnprocessable();
        $payload['questions'][0]['correct_index'] = 8;
        $this->postJson('/teaching/exams', $payload)->assertUnprocessable();
        $payload['questions'][0]['correct_index'] = 0;
        $payload['questions'][0]['options'] = [5 => 'One', 6 => 'Two'];
        $this->postJson('/teaching/exams', $payload)->assertUnprocessable();
    }
}
