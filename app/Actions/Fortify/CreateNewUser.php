<?php

namespace App\Actions\Fortify;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\PrivacyConsent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/** Self-registration for students and guardians. The account waits for an admin. */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', Rule::in(Role::selfRegistrable())],
            'accept_terms' => ['accepted'],
            'adult_confirmed' => ['accepted'],
            'policy_version' => ['required', 'string', 'max:100'],
            'password' => $this->passwordRules(),
        ])->validate();

        app(PrivacyConsent::class)->validate($input['policy_version']);

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => Str::lower($input['email']),
                'phone' => $input['phone'] ?? null,
                'password' => $input['password'],
                'locale' => app()->getLocale(),
                'terms_accepted_at' => now(),
            ]);
            $user->forceFill(['status' => UserStatus::Pending->value])->save();
            $user->assignRole($input['role']);

            app(PrivacyConsent::class)->record($user, $user, 'registration');

            return $user;
        });
    }
}
