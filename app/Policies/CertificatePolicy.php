<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function create(User $u): bool
    {
        return $u->hasAnyRole(['admin', 'super_admin']);
    }

    public function update(User $u, Certificate $c): bool
    {
        return $u->hasAnyRole(['admin', 'super_admin']);
    }

    public function view(User $u, Certificate $c): bool
    {
        return $u->staffCan('certificates.manage') || $c->student_id === $u->id || $c->student?->guardian_id === $u->id;
    }
}
