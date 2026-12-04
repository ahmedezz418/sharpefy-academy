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
        if(!config('academy.juniors_ready')) throw \Illuminate\Validation\ValidationException::withMessages(['name'=>__('academy.parent_policy')]);
        \Illuminate\Support\Facades\Validator::make($data,['age_group'=>'required|in:15-17'])->validate();
        if(!config('academy.mail_ready')||in_array(config('mail.default'),['log','array'])) throw \Illuminate\Validation\ValidationException::withMessages(['name'=>__('academy.parent_policy')]);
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
            $child->forceFill(['status' => UserStatus::Pending->value])->save();
            $child->assignRole(Role::Student->value);

            activity('users')->causedBy($guardian)->performedOn($child)
                ->event('child.created')->log('child.created');

            \Illuminate\Support\Facades\DB::afterCommit(fn()=>$guardian->notify(new \App\Notifications\ParentConsentInvitation($child->id,config('privacy.policy_version'))));

            return $child;
        });
    }
}
