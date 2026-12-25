<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

enum BookingStatus: string
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Done = 'done';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Missed = 'missed';

    /** Bookings that hold their time, so nobody else can take it. */
    public const array OPEN = [self::Requested, self::Confirmed, self::Arrived];

    public function isOpen(): bool
    {
        return in_array($this, self::OPEN, true);
    }

    /** @return list<self> where the clinic can take a booking from here */
    public function next(): array
    {
        return match ($this) {
            self::Requested => [self::Confirmed, self::Declined],
            self::Confirmed => [self::Arrived, self::Done, self::Missed, self::Cancelled],
            self::Arrived => [self::Done, self::Cancelled],
            default => [],
        };
    }
}
