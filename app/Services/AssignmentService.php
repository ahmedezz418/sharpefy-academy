<?php

namespace App\Services;

use App\Events\AssignmentSubmitted;
use App\Events\SubmissionReviewed;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function create(Cohort $cohort, array $data): Assignment
    {
        if ($data['student_id'] ?? null) {
            abort_unless($cohort->enrollments()->where('student_id', $data['student_id'])->where('status', 'active')->exists(), 422);
        }

        return Assignment::create(['cohort_id' => $cohort->id] + $data);
    }

    public function submit(Assignment $assignment, User $student, array $data, ?UploadedFile $file): Submission
    {
        abort_unless($student->can('view', $assignment), 403);
        if ($assignment->due_at && now()->gt($assignment->due_at)) {
            throw ValidationException::withMessages(['body' => __('learning.closed_task')]);
        }
        $path = $file?->store('submissions', 'learning');
        try {
            return DB::transaction(function () use ($assignment, $student, $data, $file, $path) {
                // Serialize first submissions as well as reviews under the assignment row.
                Assignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
                $s = Submission::firstOrNew(['assignment_id' => $assignment->id, 'student_id' => $student->id]);
                if ($s->status === 'accepted') {
                    throw ValidationException::withMessages(['body' => __('learning.accepted_task')]);
                }
                $old = $s->path;
                $s->body = $data['body'] ?? null;
                if ($file) {
                    $s->fill(['path' => $path, 'name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                        'mime' => (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname()), 'bytes' => $file->getSize()]);
                }
                $s->status = 'submitted';
                $s->feedback = null;
                $s->reviewed_by = null;
                $s->reviewed_at = null;
                $s->save();
                DB::afterCommit(function () use ($s, $file, $old) {
                    if ($file && $old) {
                        Storage::disk('learning')->delete($old);
                    }
                    event(new AssignmentSubmitted($s->id));
                });

                return $s;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('learning')->delete($path);
            } throw $e;
        }
    }

    public function review(Submission $submission, User $teacher, array $data): void
    {
        DB::transaction(function () use ($submission, $teacher, $data) {
            Assignment::whereKey($submission->assignment_id)->lockForUpdate()->firstOrFail();
            $submission->refresh();
            if ($submission->status !== 'submitted') {
                throw ValidationException::withMessages(['status' => __('learning.review_conflict')]);
            }
            $submission->status = $data['status'];
            $submission->feedback = $data['feedback'];
            $submission->reviewed_by = $teacher->id;
            $submission->reviewed_at = now();
            $submission->save();
            DB::afterCommit(fn () => event(new SubmissionReviewed($submission->id)));
        });
    }
}
