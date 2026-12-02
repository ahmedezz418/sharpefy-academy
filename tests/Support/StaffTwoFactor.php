<?php

namespace Tests\Support;

use App\Models\User;

trait StaffTwoFactor
{
    // Existing business-rule tests use a staff member who has already completed enrollment.
    protected function enrollStaff(User $user): void
    {
        if ($user->hasAnyRole(['admin', 'super_admin', 'teacher'])) {
            $user->forceFill([
                'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
                'two_factor_recovery_codes' => encrypt(json_encode(['fixture-recovery-code'])),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }
    }
}
