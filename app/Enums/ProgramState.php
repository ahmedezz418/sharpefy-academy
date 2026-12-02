<?php

namespace App\Enums;

/** Masterplan §13.5. The allowed moves are the only way a program changes state. */
enum ProgramState: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case RegistrationOpen = 'registration_open';
    case Full = 'full';
    case Started = 'started';
    case Closed = 'closed';
    case Archived = 'archived';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Draft => [self::InReview],
            self::InReview => [self::Draft, self::Approved],
            self::Approved => [self::RegistrationOpen, self::Draft],
            self::RegistrationOpen => [self::Full, self::Started, self::Approved],
            self::Full => [self::RegistrationOpen, self::Started],
            self::Started => [self::Closed],
            self::Closed => [self::Archived],
            self::Archived => [],
        };
    }

    public function canMoveTo(self $target): bool
    {
        return in_array($target, $this->next(), true);
    }

    /** Joining (and so paying) is possible only while registration is open. */
    public function acceptsEnrolment(): bool
    {
        return $this === self::RegistrationOpen;
    }

    /** Shown in the public catalogue. */
    public function isListed(): bool
    {
        return in_array($this, [self::RegistrationOpen, self::Full, self::Started], true);
    }

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
