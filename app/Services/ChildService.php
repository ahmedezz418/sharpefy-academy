<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChildService
{
    public function create(User $guardian, array $data): User
    {
        app(PrivacyConsent::class)->validate($data['policy_version']);

        return DB::transaction(function () use ($guardian, $data) {
            // A child created by an approved guardian is approved with them.
            $child = User::create([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'age_group' => $data['age_group'],
                'password' => $data['password'],
                'locale' => $guardian->locale ?? app()->getLocale(),
                'timezone' => $guardian->timezone ?? 'UTC',
                'guardian_id' => $guardian->id,
            ]);
            $child->forceFill(['status' => UserStatus::Approved->value, 'approved_at' => now()])->save();
            $child->assignRole(Role::Student->value);

            activity('users')->causedBy($guardian)->performedOn($child)
                ->event('child.created')->log('child.created');

            app(PrivacyConsent::class)->record($guardian, $child, 'guardian_child');

            return $child;
        });
    }
}
