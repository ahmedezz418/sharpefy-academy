<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Program;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function issue(array $data, User $admin): Certificate
    {
        abort_unless($admin->hasAnyRole(['admin', 'super_admin']), 403);
        $student = User::findOrFail($data['student_id']);
        if (! $student->hasRole('student') || ! Enrollment::where('student_id', $student->id)->whereIn('status', ['active', 'completed'])->whereHas('cohort', fn ($q) => $q->where('program_id', $data['program_id']))->exists()) {
            throw ValidationException::withMessages(['student_id' => __('forms.invalid')]);
        }
        $program = Program::findOrFail($data['program_id']);
        $kind = $data['kind'] ?? 'completion';
        if ($kind === 'completion' && ! in_array($program->state->value, ['closed', 'archived'], true) &&
            ! Enrollment::where('student_id', $student->id)->where('status', 'completed')
                ->whereHas('cohort', fn ($q) => $q->where('program_id', $program->id))->exists()) {
            throw ValidationException::withMessages(['program_id' => __('certificates.course_not_finished')]);
        }
        if (! app(CourseEligibility::class)->certificate($program, $student) || app(CertificateReadiness::class)->extraMissing($program,$student)) {
            throw ValidationException::withMessages(['student_id' => __('discovery.certificate_ineligible')]);
        }
        $code = strtoupper(Str::random(32));
        try {
            return DB::transaction(function () use ($data, $admin, $student, $program, $kind, $code) {
                $c = Certificate::create(['code' => $code, 'student_id' => $student->id, 'program_id' => $program->id,
                    'issued_by' => $admin->id, 'kind' => $kind, 'details' => $data['details'] ?? null, 'issued_at' => now(),
                    'student_display_name' => $data['student_display_name'] ?? $student->name,
                    'program_display_name' => $data['program_display_name'] ?? $program->title]);
                app(CertificatePdf::class)->store($c);
                activity('certificates')->causedBy($admin)->performedOn($c)->event('certificate.issued')->log('certificate.issued');
                return $c;
            });
        } catch (\Throwable $e) {
            Storage::disk('certificates')->delete('issued/'.$code.'.pdf');
            throw $e;
        }
    }

    public function revoke(Certificate $c, User $by): void
    {
        if (! $c->revoked_at) {
            $c->forceFill(['revoked_at' => now()])->save();
            activity('certificates')->causedBy($by)->performedOn($c)->event('certificate.revoked')->log('certificate.revoked');
        }
    }
}
