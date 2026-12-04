<?php

namespace App\Services;

use App\Models\CareerPath;
use App\Models\Certificate;
use App\Models\Program;
use App\Models\SharpEvidence;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SharpAwards
{
    public function award(Program $program, User $user, ?User $reviewer = null): Certificate
    {
        return DB::transaction(function () use ($program, $user, $reviewer) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return Certificate::firstOrCreate(['student_id' => $user->id, 'program_id' => $program->id, 'kind' => 'completion', 'career_path_id' => null],
                ['code' => strtoupper(Str::random(32)), 'issued_by' => $reviewer?->id, 'issued_at' => now(), 'student_display_name' => $user->name,
                    'program_display_name' => $program->getTranslation('title', in_array($user->locale, ['fr', 'en']) ? $user->locale : 'fr', false),
                    'details' => 'SHARPEFY LTD · '.$program->code.' · '.$program->programme_type.' · '.$program->level.' · Inspired by ESCO']);
        });
    }

    public function career(CareerPath $path, User $user, User $reviewer): ?Certificate
    {
        $programs = $path->programs()->get();
        if (! $path->program_codes || $programs->count() !== count($path->program_codes)) {
            return null;
        }
        $completed = Certificate::where('student_id', $user->id)->whereIn('program_id', $programs->pluck('id'))->whereNull('career_path_id')->whereNull('revoked_at')->distinct()->count('program_id');
        if ($completed !== $programs->count()) {
            return null;
        }
        foreach (['sharpstone', 'sharpview'] as $kind) {
            if (! SharpEvidence::where('user_id', $user->id)->where('career_path_id', $path->id)->where('kind', $kind)->where('status', 'approved')->exists()) {
                return null;
            }
        }

        return DB::transaction(function () use ($path, $user, $reviewer, $programs) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            return Certificate::firstOrCreate(['student_id' => $user->id, 'career_path_id' => $path->id, 'kind' => 'completion'], ['program_id' => $programs->last()->id, 'code' => strtoupper(Str::random(32)), 'issued_by' => $reviewer->id, 'issued_at' => now(), 'student_display_name' => $user->name, 'program_display_name' => $path->name, 'details' => 'SHARPEFY LTD · '.$path->code.' · Career · '.$path->start_level.' → '.$path->end_level]);
        });
    }
}
