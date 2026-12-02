<?php

namespace App\Services;

use App\Models\User;
use App\Support\StaffPermissions;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\{Role, Permission};
use Spatie\Permission\PermissionRegistrar;

class StaffRoles
{
    public function registry(): void { foreach (StaffPermissions::ALL as $key) Permission::findOrCreate($key, 'web'); }
    public function save(User $u, array $data, ?Role $role = null): Role
    {
        Gate::forUser($u)->authorize('manage', Role::class);
        return DB::transaction(function () use ($u, $data, $role) {
            $this->registry();
            SettingLock::lock();
            if ($role && (in_array($role->name, \App\Enums\Role::values(), true) || $role->guard_name !== 'web')) throw ValidationException::withMessages(['role' => __('completeness.base_role')]);
            if (! $role && Role::where('name', $data['name'])->where('guard_name', 'web')->exists()) throw ValidationException::withMessages(['name' => __('completeness.role_exists')]);
            $role ??= Role::create(['name' => $data['name'], 'guard_name' => 'web']);
            // Role identifiers are immutable so references and audit trails remain stable.
            $role->syncPermissions($data['permissions']);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            activity('roles')->causedBy($u)->performedOn($role)->withProperties(['permissions' => $data['permissions']])->event('role.saved')->log('role.saved');
            return $role;
        });
    }
    public function assign(User $u, User $target, Role $role): void
    {
        Gate::forUser($u)->authorize('manage', Role::class);
        abort_if($u->is($target) || $target->isChild() || $target->hasRole('super_admin') || in_array($role->name, \App\Enums\Role::values(), true) || $role->guard_name !== 'web', 403);
        DB::transaction(function () use ($u, $target, $role) {
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            abort_if($target->isChild() || $target->hasRole('super_admin'), 403);
            $target->syncRoles([$role]); $target->syncPermissions([]);
            DB::table('sessions')->where('user_id', $target->id)->delete();
            \App\Support\PublicPageCache::invalidate();
            activity('roles')->causedBy($u)->performedOn($target)->withProperties(['role_id' => $role->id])->event('role.assigned')->log('role.assigned');
        });
    }
}
