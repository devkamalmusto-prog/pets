<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Modules\Clinic\Domain\Booking;
use Modules\Health\Domain\BookedVisitCancelled;

/** When the owner strikes a visit from the pet's calendar, the clinic learns that nobody is coming. */
final class CancelStruckVisit
{
    public function __construct(private readonly BookVisit $bookings) {}

    public function handle(BookedVisitCancelled $event): void
    {
        $booking = Booking::query()->open()->with(['practice', 'pet'])->find($event->bookingId);
        if ($booking !== null) {
            $this->bookings->cancelByClient($booking);
        }
    }
}
