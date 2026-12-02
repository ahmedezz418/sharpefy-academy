<?php

namespace App\Support;

use App\Enums\Role;

/**
 * The three sign-in entry points share one auth backend. A portal only
 * decides which roles may sign in through it and where its login page lives.
 */
final class Portal
{
    public const LEARNER = 'learner';
    public const TEACHER = 'teacher';
    public const ADMIN = 'admin';

    public static function all(): array
    {
        return [self::LEARNER, self::TEACHER, self::ADMIN];
    }

    public static function normalize(?string $portal): string
    {
        return in_array($portal, self::all(), true) ? $portal : self::LEARNER;
    }

    /** @return list<string> */
    public static function rolesFor(string $portal): array
    {
        return match ($portal) {
            self::TEACHER => [Role::Teacher->value],
            self::ADMIN => [Role::Admin->value, Role::SuperAdmin->value],
            default => [Role::Student->value, Role::Guardian->value],
        };
    }

    public static function loginPath(string $portal): string
    {
        return match ($portal) {
            self::TEACHER => '/teacher/login',
            self::ADMIN => '/admin/login',
            default => '/login',
        };
    }

    public static function fromPath(string $path): string
    {
        return match (true) {
            str_starts_with($path, 'admin') => self::ADMIN,
            str_starts_with($path, 'teacher') => self::TEACHER,
            default => self::LEARNER,
        };
    }
}
