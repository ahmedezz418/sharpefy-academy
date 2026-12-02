<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Guardian = 'guardian';

    /** Roles that may register themselves (and then wait for approval). */
    public static function selfRegistrable(): array
    {
        return [self::Student->value, self::Guardian->value];
    }

    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }

    public function isStaff(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }

    /** Where the role lands after sign-in. */
    public function home(): string
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => '/admin',
            self::Teacher => '/teacher',
            self::Guardian => '/guardian',
            self::Student => '/student',
        };
    }
}
