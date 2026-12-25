<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\Practice;

/** Works out which times are still free at a desk. */
final class FreeTimes
{
    /**
     * @return array<string, list<string>> day => the moments a visit can start, for as many days as asked
     */
    public function week(Practice $practice, CarbonImmutable $from, int $days, int $minutes, ?string $doctorId): array
    {
        $first = $from->max(today());
        $last = $from->addDays($days - 1)->min(today()->addDays($practice->days_ahead));
        $taken = $this->taken($practice, $first, $last->endOfDay());
        $free = [];
        for ($day = $first->startOfDay(); $day->lte($last); $day = $day->addDay()) {
            $free[$day->toDateString()] = $this->day($practice, $day, $minutes, $doctorId, $taken);
        }

        return $free;
    }

    /** The desk may squeeze someone in outside the hours, but nobody can take a time that is full. */
    public function has(Practice $practice, CarbonImmutable $start, int $minutes, ?string $doctorId, ?string $besides = null): bool
    {
        $end = $start->addMinutes($minutes);

        return $this->fits($practice, $start, $end, $doctorId, $this->taken($practice, $start->startOfDay(), $start->endOfDay())->where('id', '!=', $besides));
    }

    /**
     * @param  Collection<int, Booking>  $taken
     * @return list<string>
     */
    private function day(Practice $practice, CarbonImmutable $day, int $minutes, ?string $doctorId, Collection $taken): array
    {
        $open = $practice->openOn($day);
        if ($open === null) {
            return [];
        }
        [$opens, $closes] = $open;
        $soonest = now()->addHours($practice->notice_hours);
        $today = $taken->filter(fn (Booking $booking): bool => $booking->starts_at->isSameDay($day));
        $free = [];
        for ($start = $opens; $start->addMinutes($minutes)->lte($closes); $start = $start->addMinutes($practice->slot_minutes)) {
            if ($start->gte($soonest) && $this->fits($practice, $start, $start->addMinutes($minutes), $doctorId, $today)) {
                $free[] = $start->toIso8601String();
            }
        }

        return $free;
    }

    /** @param Collection<int, Booking> $taken */
    private function fits(Practice $practice, CarbonImmutable $start, CarbonImmutable $end, ?string $doctorId, Collection $taken): bool
    {
        $same = $taken->filter(fn (Booking $booking): bool => $booking->starts_at->lt($end) && $booking->ends_at->gt($start));

        return $same->count() < $practice->capacity && ($doctorId === null || ! $same->contains('vet_profile_id', $doctorId));
    }

    /** @return Collection<int, Booking> */
    private function taken(Practice $practice, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $practice->bookings()->open()->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->get(['id', 'practice_id', 'vet_profile_id', 'starts_at', 'ends_at'])->toBase();
    }
}
