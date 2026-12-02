<?php

namespace App\Services;

use App\Jobs\BuildPrivacyExport;
use App\Models\AssistantConversation;
use App\Models\FormSubmission;
use App\Models\PrivacyRequest;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PrivacyService
{
    public function subject(User $actor, int $subjectId): User
    {
        $subject = User::findOrFail($subjectId);
        abort_unless(! $actor->isChild() && ($actor->id === $subject->id
            || ($actor->hasRole('guardian') && $subject->guardian_id === $actor->id)), 403);

        return $subject;
    }

    public function request(User $actor, int $subjectId, string $kind): PrivacyRequest
    {
        abort_unless($actor->isApproved() && in_array($kind, ['export', 'deletion'], true), 403);
        $this->subject($actor, $subjectId);

        return DB::transaction(function () use ($actor, $subjectId, $kind) {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $existing = PrivacyRequest::where('user_id', $actor->id)->where('subject_id', $subjectId)->where('kind', $kind)
                ->whereIn('status', ['requested', 'reviewing'])->first();
            if ($existing) {
                return $existing;
            }
            $record = PrivacyRequest::create(['user_id' => $actor->id, 'subject_id' => $subjectId, 'kind' => $kind]);
            activity('privacy')->causedBy($actor)->performedOn($record)->event('privacy.requested')->log('privacy.requested');
            if ($kind === 'export') {
                BuildPrivacyExport::dispatch($record->id)->afterCommit();
            }

            return $record;
        });
    }

    public function review(PrivacyRequest $record, User $by, string $status): void
    {
        Gate::forUser($by)->authorize('review', $record);
        DB::transaction(function () use ($record, $by, $status) {
            $record = PrivacyRequest::whereKey($record->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($record->status, ['requested', 'reviewing'], true), 409);
            // Deletion completion deliberately has no generic automatic transition: retention is owner-dependent.
            abort_unless(in_array($status, ['reviewing', 'rejected'], true), 422);
            $record->forceFill(['status' => $status, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
            activity('privacy')->causedBy($by)->performedOn($record)->event('privacy.reviewed')->log('privacy.reviewed');
        });
    }

    public function generate(int $id): void
    {
        DB::transaction(function () use ($id) {
            $record = PrivacyRequest::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($record->kind !== 'export' || $record->status !== 'requested') {
                return;
            }
            $actor = User::find($record->user_id);
            if (! $actor || ! $actor->isApproved() || ! Gate::forUser($actor)->allows('view', $record)) {
                $record->forceFill(['status' => 'rejected'])->save();

                return;
            }
            $subject = $this->subject($actor, $record->subject_id);
            $disk = Storage::disk('privacy');
            $file = 'exports/'.Str::uuid().'.zip';
            $disk->makeDirectory('exports');
            $zip = new ZipArchive;
            abort_unless($zip->open($disk->path($file), ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500);
            try {
                $payload = $this->payload($subject, $zip);
                $zip->addFromString('data.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                if (! $zip->close()) {
                    throw new \RuntimeException('Export archive could not be closed');
                }
                $record->forceFill(['path' => $file, 'status' => 'ready', 'expires_at' => now()->addHours(max(1, config('privacy.export_hours')))])->save();
            } catch (\Throwable $e) {
                // Avoid storing partial archives or personal data in exception messages.
                unset($zip);
                $disk->delete($file);
                throw $e;
            }
        });
    }

    private function payload(User $subject, ZipArchive $zip): array
    {
        $id = $subject->id;
        $data = ['profile' => $subject->only(['id', 'name', 'email', 'username', 'phone', 'locale', 'timezone', 'age_group', 'guardian_id', 'terms_accepted_at', 'created_at'])];
        $queries = [
            'enrollments' => ['student_id', ['id', 'cohort_id', 'status', 'created_at']],
            'lesson_progress' => ['student_id', ['program_id', 'lesson_key', 'completed_at']],
            'attendances' => ['student_id', ['class_session_id', 'status', 'joined_at', 'left_at']],
            'learning_logs' => ['student_id', ['class_session_id', 'topic', 'task', 'note', 'review_date']],
            'certificates' => ['student_id', ['code', 'program_id', 'kind', 'details', 'issued_at', 'revoked_at']],
            'waitlist_requests' => ['student_id', ['program_id', 'created_at']],
            'messages' => ['user_id', ['event', 'locale', 'url', 'read_at', 'created_at']],
            'communication_preferences' => ['user_id', ['channels', 'marketing']],
            'saved_courses' => ['student_id', ['program_id', 'created_at']],
            'course_reviews' => ['student_id', ['program_id', 'rating', 'body', 'status', 'created_at']],
            'course_questions' => ['student_id', ['program_id', 'question', 'answer', 'published', 'created_at']],
        ];
        foreach ($queries as $table => [$key, $columns]) {
            $data[$table] = DB::table($table)->where($key, $id)->get($columns)->all();
        }
        $data['consents'] = DB::table('consent_records')->where('subject_id', $id)
            ->orWhere(fn ($q) => $q->where('user_id', $id)->whereNull('subject_id'))
            ->get(['purpose', 'policy_version', 'accepted', 'created_at'])->all();
        // Children never receive billing; guardian exports include only invoices they pay.
        $data['invoices'] = $subject->isChild() ? [] : DB::table('invoices')->where('user_id', $id)
            ->get(['number', 'student_id', 'period_start', 'period_end', 'subtotal_cents', 'discount_cents', 'amount_cents', 'currency', 'status', 'paid_at'])->all();
        $data['payments'] = $subject->isChild() ? [] : DB::table('payments')->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('invoices.user_id', $id)->get(['invoices.number', 'payments.id', 'payments.gateway', 'payments.status', 'payments.amount_cents', 'payments.refunded_cents', 'payments.currency', 'payments.confirmed_at'])->all();
        $data['refunds'] = $subject->isChild() ? [] : DB::table('refunds')->join('payments', 'payments.id', '=', 'refunds.payment_id')
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')->where('invoices.user_id', $id)
            ->get(['invoices.number', 'refunds.payment_id', 'refunds.amount_cents', 'refunds.created_at'])->all();
        $data['submissions'] = [];
        foreach (Submission::where('student_id', $id)->cursor() as $s) {
            $row = $s->only(['id', 'assignment_id', 'body', 'name', 'mime', 'bytes', 'status', 'feedback', 'created_at', 'reviewed_at']);
            if ($s->path) {
                $row['file'] = $this->attachment($zip, 'learning', $s->path, 'submissions/'.$s->id);
            }
            $data['submissions'][] = $row;
        }
        $data['forms'] = [];
        foreach (FormSubmission::where('user_id', $id)->cursor() as $s) {
            $answers = $s->answers;
            foreach ($answers as $key => $answer) {
                if (is_array($answer) && isset($answer['path'])) {
                    $answers[$key] = ['name' => $answer['name'] ?? null,
                        'file' => $this->attachment($zip, 'forms', $answer['path'], 'forms/'.$s->id.'/'.$key)];
                }
            }
            $data['forms'][] = $s->only(['id', 'form_definition_id', 'revision', 'status', 'recommended_program_id', 'assessment_at', 'assessment_timezone', 'created_at']) + ['answers' => $answers];
        }

        $data['assistant_conversations'] = $subject->isChild() ? [] : AssistantConversation::where('user_id', $id)->get()
            ->map(fn ($conversation) => ['id' => $conversation->id, 'created_at' => $conversation->created_at, 'turns' => $conversation->turns ?? []])->all();

        return $data;
    }

    private function attachment(ZipArchive $zip, string $disk, string $path, string $name): ?string
    {
        // Stored paths are application-issued; never follow a path outside its private disk.
        abort_if(str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, ':'), 500);
        if (! Storage::disk($disk)->exists($path)) {
            return null;
        }
        if (! $zip->addFile(Storage::disk($disk)->path($path), $name)) {
            throw new \RuntimeException('Export attachment could not be added');
        }

        return $name;
    }

    public function purgeExpired(): int
    {
        $count = 0;
        foreach (PrivacyRequest::where('status', 'ready')->where('expires_at', '<=', now())->cursor() as $record) {
            DB::transaction(function () use ($record, &$count) {
                $record = PrivacyRequest::whereKey($record->id)->lockForUpdate()->firstOrFail();
                if ($record->status !== 'ready' || $record->expires_at->isFuture()) {
                    return;
                }
                Storage::disk('privacy')->delete($record->path);
                $record->forceFill(['path' => null, 'status' => 'expired'])->save();
                $count++;
            });
        }

        return $count;
    }
}
