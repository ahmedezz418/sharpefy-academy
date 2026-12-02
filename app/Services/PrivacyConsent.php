<?php

namespace App\Services;

use App\Models\ConsentRecord;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PrivacyConsent
{
    public function validate(?string $version): void
    {
        if (! $version || $version !== config('privacy.policy_version')
            || (app()->isProduction() && (! config('privacy.policy_approved') || str_starts_with($version, 'draft')))) {
            throw ValidationException::withMessages(['policy_version' => __('hardening.policy_changed')]);
        }
    }

    public function record(User $actor, User $subject, string $purpose): void
    {
        ConsentRecord::create(['user_id' => $actor->id, 'subject_id' => $subject->id, 'purpose' => $purpose,
            'policy_version' => config('privacy.policy_version'), 'accepted' => true]);
    }
}
