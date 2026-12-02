<?php

namespace App\Enums;

/** Masterplan §13.6. Success is never announced from a button press, only from a verified confirmation. */
enum PaymentStatus: string
{
    case Processing = 'processing';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    /** @return list<self> What this status may become. Anything else is a late or duplicate message and is ignored. */
    public function next(): array
    {
        return match ($this) {
            self::Processing => [self::Confirmed, self::Failed, self::Cancelled],
            self::Confirmed => [self::PartiallyRefunded, self::Refunded],
            self::PartiallyRefunded => [self::Refunded],
            // A failed or cancelled attempt is final: a new attempt is a new payment.
            self::Failed, self::Cancelled, self::Refunded => [],
        };
    }

    public function canBecome(self $target): bool
    {
        return in_array($target, $this->next(), true);
    }

    public function isPaid(): bool
    {
        return in_array($this, [self::Confirmed, self::PartiallyRefunded], true);
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
