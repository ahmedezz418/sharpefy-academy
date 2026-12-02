<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'afiidah:make-super-admin {email} {name}';

    protected $description = 'Create (or promote) a super admin. The password is asked for, never passed on the command line.';

    public function handle(): int
    {
        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $password = $this->secret('Password (min 12 characters)');
        if (strlen((string) $password) < 12 || $password !== $this->secret('Repeat the password')) {
            $this->error('Password too short or the two entries differ.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => strtolower($this->argument('email'))],
            ['name' => $this->argument('name'), 'password' => $password, 'locale' => 'ar'],
        );
        $user->forceFill(['status' => UserStatus::Approved->value, 'approved_at' => now()])->save();
        $user->syncRoles([Role::SuperAdmin->value]);

        $this->info("Super admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
