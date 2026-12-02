<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AcademicAccess;

class AcademicRecordPolicy
{
    public function view(User $user, $record): bool
    {
        if ($record instanceof \App\Models\AcademicIntervention) return $this->update($user,$record);
        if ($record instanceof \App\Models\AcademicReport && !$record->approved_at) return $this->update($user,$record);
        return app(AcademicAccess::class)->read($user,$record->enrollment);
    }
    public function update(User $user, $record): bool { return app(AcademicAccess::class)->manage($user,$record->enrollment); }
}
