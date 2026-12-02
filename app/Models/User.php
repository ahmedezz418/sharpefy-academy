<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected $fillable = [
        'name', 'email', 'username', 'phone', 'locale', 'timezone', 'age_group',
        'guardian_id', 'password', 'terms_accepted_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** One role per account. */
    public function getRoleAttribute(): ?string
    {
        return $this->roles->first()?->name;
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole([Role::Admin->value, Role::SuperAdmin->value]) || \App\Support\StaffPermissions::custom($this);
    }

    public function staffCan(string $permission): bool
    {
        return ! $this->isChild() && $this->isApproved() && ($this->hasAnyRole(['admin', 'super_admin']) ||
            (\App\Support\StaffPermissions::custom($this) && $this->checkPermissionTo($permission, 'web')));
    }

    public function needsStaffTwoFactor(): bool { return $this->isStaff() || $this->hasRole('teacher'); }

    public function isApproved(): bool
    {
        return $this->status === UserStatus::Approved->value;
    }

    public function isChild(): bool
    {
        return $this->guardian_id !== null;
    }

    /** Fortify's username is the request field "login", not a persisted user column. */
    public function twoFactorQrCodeUrl()
    {
        return app(TwoFactorAuthenticationProvider::class)->qrCodeUrl(
            config('app.name'),
            $this->email ?? $this->username ?? (string) $this->id,
            Fortify::currentEncrypter()->decrypt($this->two_factor_secret)
        );
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(self::class, 'guardian_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'guardian_id');
    }
}
