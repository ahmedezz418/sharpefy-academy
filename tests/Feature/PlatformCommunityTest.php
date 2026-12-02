<?php

namespace Tests\Feature;

use App\Models\{CourseReview, CourseQuestion, LessonProgress, Enrollment, User, InstructorProfile};
use App\Services\{CourseCommunity, TeachingService};
use Illuminate\Support\Facades\{DB, Queue};
use Tests\TeachingCase;

class PlatformCommunityTest extends TeachingCase
{
    private function activate(): void { Enrollment::where('student_id', $this->student->id)->first()->forceFill(['status' => 'active'])->save(); }
    private function reviewUrl(): string { return '/courses/'.$this->program->id.'/reviews'; }
    private function communityUrl(): string { return '/en/data/courses/'.$this->program->slug.'/community'; }

    public function test_review_requires_active_or_completed_seat_and_is_unique(): void
    {
        Enrollment::where('student_id', $this->student->id)->first()->forceFill(['status' => 'pending'])->save();
        $this->actingAs($this->student)->postJson($this->reviewUrl(), ['rating' => 5, 'body' => 'Helpful'])->assertForbidden();
        $this->activate();
        $this->postJson($this->reviewUrl(), ['rating' => 6, 'body' => 'Bad'])->assertUnprocessable();
        $this->postJson($this->reviewUrl(), ['rating' => 5, 'body' => 'Helpful', 'status' => 'approved'])->assertUnprocessable();
        $this->postJson($this->reviewUrl(), ['rating' => 5, 'body' => 'Helpful'])->assertCreated()->assertJsonPath('status', 'pending');
        $this->postJson($this->reviewUrl(), ['rating' => 3, 'body' => 'Duplicate'])->assertUnprocessable();
        $this->assertSame(1, CourseReview::count());
        Enrollment::where('student_id', $this->student->id)->first()->forceFill(['status' => 'completed'])->save();
        $this->assertTrue($this->student->can('create', [CourseReview::class, $this->program]));
    }

    public function test_moderation_public_aggregate_and_instructor_rating_expose_only_approved_adult_reviews(): void
    {
        $this->activate(); $this->student->update(['name' => 'First Middle Last', 'email' => 'private@example.test']);
        $id = $this->actingAs($this->student)->postJson($this->reviewUrl(), ['rating' => 4, 'body' => 'Helpful'])->json('id');
        $this->getJson($this->communityUrl())->assertOk()->assertJsonPath('count', 0)->assertDontSee('Helpful');
        $this->postJson('/admin/reviews/'.$id.'/moderate', ['action' => 'approved'])->assertForbidden();
        $this->actingAs($this->account('admin'))->postJson('/admin/reviews/'.$id.'/moderate', ['action' => 'approved'])->assertOk();
        $this->getJson($this->communityUrl())->assertOk()->assertJsonPath('count', 1)->assertJsonPath('average', 4)->assertJsonPath('reviews.0.display_name', 'First L.')
            ->assertDontSee('private@example.test')->assertDontSee('Middle')->assertDontSee('student_id')->assertDontSee('SECRET-ANSWER-KEY');
        $this->assertSame(['count' => 1, 'average' => 4.0], app(CourseCommunity::class)->instructorRating($this->teacher->id));
        $this->postJson('/admin/reviews/'.$id.'/moderate', ['action' => 'hidden'])->assertOk();
        $this->getJson($this->communityUrl())->assertJsonPath('count', 0);
        $this->assertDatabaseHas('activity_log', ['event' => 'review.hidden']);
    }

    public function test_child_reviews_are_denied_and_existing_reviews_disappear_on_child_link_or_suspension(): void
    {
        $this->activate(); $guardian = $this->account('guardian');
        $this->student->update(['guardian_id' => $guardian->id, 'name' => 'PRIVATE-CHILD']);
        $this->actingAs($this->student)->postJson($this->reviewUrl(), ['rating' => 5, 'body' => 'Child review'])->assertForbidden();
        $r = CourseReview::create(['student_id' => $this->student->id, 'program_id' => $this->program->id, 'rating' => 5, 'body' => 'PRIVATE-CHILD']);
        $r->status = 'approved'; $r->save();
        $this->getJson($this->communityUrl())->assertJsonPath('count', 0)->assertDontSee('PRIVATE-CHILD');
        $this->student->update(['guardian_id' => null]);
        $this->student->forceFill(['status' => 'suspended'])->save();
        $this->getJson($this->communityUrl())->assertRedirect(); // Suspended authenticated sessions are stopped globally.
        $this->app['auth']->forgetGuards();
        $this->getJson($this->communityUrl())->assertJsonPath('count', 0);
    }

    public function test_saved_courses_are_idempotent_private_and_never_serialize_content_or_staff_notes(): void
    {
        $url = '/saved-courses/'.$this->program->id;
        $this->actingAs($this->student)->putJson($url, ['saved' => true])->assertOk();
        $this->putJson($url, ['saved' => true])->assertOk();
        $this->getJson('/saved-courses')->assertOk()->assertJsonCount(1, 'data')->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text');
        $this->assertDatabaseCount('saved_courses', 1);
        $other = $this->account('student');
        $this->actingAs($other)->getJson('/saved-courses')->assertJsonCount(0, 'data');
        $this->actingAs($this->student)->putJson($url, ['saved' => false])->assertOk();
        $this->putJson($url, ['saved' => false])->assertOk();
        $this->assertDatabaseCount('saved_courses', 0);
        $this->actingAs($this->teacher)->getJson('/saved-courses')->assertForbidden();
    }

    public function test_continue_learning_counts_only_current_published_keys_and_revokes_paused_access(): void
    {
        $this->activate(); $lesson = $this->lesson();
        $this->lesson(['status' => 'draft', 'body' => 'DRAFT-SECRET']);
        LessonProgress::create(['student_id' => $this->student->id, 'program_id' => $this->program->id, 'lesson_key' => 'lesson-'.$lesson->id, 'completed_at' => now()]);
        LessonProgress::create(['student_id' => $this->student->id, 'program_id' => $this->program->id, 'lesson_key' => 'deleted-lesson', 'completed_at' => now()->subDay()]);
        $session = $this->cohort->sessions()->create(['number' => 1, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
        $this->actingAs($this->student)->getJson('/continue-learning')->assertOk()->assertJsonPath('courses.0.progress_percent', 50)->assertJsonPath('courses.0.last_lesson.key', 'lesson-'.$lesson->id)
            ->assertJsonPath('courses.0.next_session.id', $session->id)->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text')->assertDontSee('DRAFT-SECRET');
        Enrollment::where('student_id', $this->student->id)->first()->forceFill(['status' => 'paused'])->save();
        $this->getJson('/continue-learning')->assertJsonCount(0, 'courses');
        $this->actingAs($this->account('guardian'))->getJson('/continue-learning')->assertForbidden();
    }

    public function test_questions_are_private_and_only_assigned_teacher_answers_with_independent_faq_copy(): void
    {
        Queue::fake(); $this->activate(); $url = '/courses/'.$this->program->id.'/questions';
        $id = $this->actingAs($this->student)->postJson($url, ['question' => 'PRIVATE QUESTION'])->assertCreated()->json('id');
        $other = $this->account('student');
        app(\App\Services\EnrollmentService::class)->enroll($this->cohort, $other, asAdmin: true)->forceFill(['status' => 'active'])->save();
        $this->actingAs($other)->getJson($url)->assertOk()->assertJsonCount(0, 'data')->assertDontSee('PRIVATE QUESTION');
        $payload = ['answer' => 'PRIVATE ANSWER', 'publish' => true, 'faq' => collect(['ar','en','fr'])->mapWithKeys(fn ($l) => [$l => ['question' => 'General question', 'answer' => 'General answer']])->all()];
        $this->actingAs($this->account('teacher'))->putJson('/course-questions/'.$id, $payload)->assertForbidden();
        $this->actingAs($this->teacher)->putJson('/course-questions/'.$id, $payload)->assertOk();
        $this->actingAs($this->student)->getJson($url)->assertJsonPath('data.0.answer', 'PRIVATE ANSWER');
        $this->getJson($this->communityUrl())->assertOk()->assertJsonPath('faqs.0.question', 'General question')->assertDontSee('PRIVATE QUESTION')->assertDontSee('PRIVATE ANSWER')->assertDontSee('student_id');
        $this->assertDatabaseHas('messages', ['event' => 'course_question', 'user_id' => $this->teacher->id]);
        $this->assertDatabaseHas('messages', ['event' => 'course_answer', 'user_id' => $this->student->id]);
        $this->actingAs($this->teacher)->putJson('/course-questions/'.$id, ['answer' => 'Revised', 'publish' => false])->assertOk();
        $this->getJson($this->communityUrl())->assertJsonCount(0, 'faqs');
    }

    public function test_question_access_rechecks_current_seat_and_teacher_assignment(): void
    {
        Queue::fake(); $this->activate(); $url = '/courses/'.$this->program->id.'/questions';
        $this->actingAs($this->student)->postJson($url, ['question' => 'Private'])->assertCreated();
        $this->cohort->update(['teacher_id' => $this->account('teacher')->id]);
        $this->actingAs($this->teacher)->getJson($url)->assertForbidden();
        Enrollment::where('student_id', $this->student->id)->first()->forceFill(['status' => 'paused'])->save();
        $this->actingAs($this->student)->getJson($url)->assertForbidden();
        $this->postJson($url, ['question' => 'No access'])->assertForbidden();
    }
}
