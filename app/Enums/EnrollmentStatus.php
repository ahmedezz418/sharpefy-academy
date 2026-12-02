<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Pending = 'pending';       // seat held, waiting for payment or an admin
    case Active = 'active';
    case Waitlisted = 'waitlisted'; // no seat; not guaranteed
    case Paused = 'paused';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** Statuses that occupy a seat in the cohort. */
    public static function seatHolding(): array
    {
        return [self::Pending->value, self::Active->value, self::Paused->value];
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
