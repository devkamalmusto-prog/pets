<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Clinic\Domain\Offer;
use Modules\Clinic\Domain\Practice;
use Modules\Health\Domain\Appointment;
use Modules\Health\Domain\AppointmentStatus;
use Modules\Health\Domain\RecordKind;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;

/** The life of a booking: asked for, confirmed, moved and closed. The pet's own calendar follows every step. */
final class BookVisit
{
    public function __construct(
        private readonly FreeTimes $times,
        private readonly PracticeAccess $access,
        private readonly Notify $notify,
        private readonly Settings $settings,
    ) {}

    /** @param array<string, mixed> $fields */
    public function ask(User $client, Pet $pet, Practice $practice, array $fields): Booking
    {
        if (! $practice->is_open) {
            throw BusinessException::because('clinic::errors.closed', 409);
        }
        if (Booking::query()->open()->where('client_id', $client->id)->where('starts_at', '>', now())->count() >= $this->settings->int('clinic.open_bookings')) {
            throw BusinessException::because('clinic::errors.too_many', 409);
        }
        $offer = $this->offer($practice, $fields['offer_id'] ?? null);
        $start = CarbonImmutable::parse($fields['starts_at']);
        $minutes = $offer->minutes ?? $practice->slot_minutes;
        $free = $this->times->week($practice, $start->startOfDay(), 1, $minutes, $fields['vet_profile_id'] ?? null)[$start->toDateString()] ?? [];
        if (! in_array($start->setTimezone(config()->string('app.timezone'))->toIso8601String(), $free, true)) {
            throw BusinessException::because('clinic::errors.time_taken', field: 'starts_at');
        }
        $booking = $this->keep($practice, $start, $minutes, $fields['vet_profile_id'] ?? null, fn (): Booking => $practice->bookings()->create([
            ...$fields,
            ...$this->what($offer),
            'pet_id' => $pet->id,
            'client_id' => $client->id,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($minutes),
            'status' => $practice->confirms_itself ? BookingStatus::Confirmed : BookingStatus::Requested,
        ]));
        $this->tellDesk($booking, $practice->confirms_itself ? 'booked' : 'asked', 'calendar-plus');

        return $this->schedule($booking);
    }

    /**
     * The desk writes a booking itself, for someone on the phone or at the door.
     *
     * @param  array<string, mixed>  $fields
     */
    public function write(Practice $practice, ?Pet $pet, array $fields): Booking
    {
        $offer = $this->offer($practice, $fields['offer_id'] ?? null);
        $start = CarbonImmutable::parse($fields['starts_at']);
        $minutes = $fields['minutes'] ?? $offer->minutes ?? $practice->slot_minutes;
        unset($fields['minutes'], $fields['pet_code']);
        $booking = $this->keep($practice, $start, $minutes, $fields['vet_profile_id'] ?? null, fn (): Booking => $practice->bookings()->create([
            ...$fields,
            ...$this->what($offer),
            'pet_id' => $pet?->id,
            'client_id' => $pet?->owner_id,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($minutes),
            'status' => BookingStatus::Confirmed,
            'by_desk' => true,
        ]));
        $this->tellClient($booking, 'written', 'calendar-plus');

        return $this->schedule($booking);
    }

    /** A new time. When the client moves it, the desk says yes again unless it confirms by itself. */
    public function move(Booking $booking, CarbonImmutable $start, ?string $doctorId, bool $byDesk): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Requested, BookingStatus::Confirmed], true)) {
            throw BusinessException::because('clinic::errors.booking_closed', 409);
        }
        $minutes = (int) $booking->starts_at->diffInMinutes($booking->ends_at);
        $practice = $booking->practice;
        if (! $byDesk) {
            $free = $this->times->week($practice, $start->startOfDay(), 1, $minutes, $doctorId)[$start->toDateString()] ?? [];
            if (! in_array($start->setTimezone(config()->string('app.timezone'))->toIso8601String(), $free, true)) {
                throw BusinessException::because('clinic::errors.time_taken', field: 'starts_at');
            }
        }
        $this->keep($practice, $start, $minutes, $doctorId, fn (): bool => $booking->update([
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($minutes),
            'vet_profile_id' => $doctorId,
            'status' => $byDesk || $practice->confirms_itself ? BookingStatus::Confirmed : BookingStatus::Requested,
        ]), $booking->id);
        $byDesk ? $this->tellClient($booking, 'moved', 'calendar-clock') : $this->tellDesk($booking, 'moved_by_client', 'calendar-clock');

        return $this->schedule($booking);
    }

    /** The desk takes a booking one step on. */
    public function step(Booking $booking, BookingStatus $to, ?string $reply): Booking
    {
        if (! in_array($to, $booking->status->next(), true)) {
            throw BusinessException::because('clinic::errors.booking_closed', 409);
        }
        $booking->update(['status' => $to, 'reply' => $reply ?? $booking->reply]);
        match ($to) {
            BookingStatus::Confirmed => $this->tellClient($booking, 'confirmed', 'calendar-check'),
            BookingStatus::Declined => $this->tellClient($booking, 'declined', 'circle-x'),
            BookingStatus::Cancelled => $this->tellClient($booking, 'cancelled', 'circle-x'),
            BookingStatus::Done => $this->tellClient($booking, 'finished', 'star'),
            default => null,
        };

        return $this->schedule($booking);
    }

    public function cancelByClient(Booking $booking): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Requested, BookingStatus::Confirmed], true)) {
            throw BusinessException::because('clinic::errors.booking_closed', 409);
        }
        $booking->update(['status' => BookingStatus::Cancelled]);
        $this->tellDesk($booking, 'cancelled_by_client', 'circle-x');

        return $this->schedule($booking);
    }

    /** @return array<string, mixed> what is written on a booking from the service it is for */
    private function what(?Offer $offer): array
    {
        return $offer === null
            ? ['kind' => RecordKind::Visit, 'title' => __('clinic::messages.visit')]
            : ['offer_id' => $offer->id, 'kind' => $offer->kind, 'title' => $offer->name, 'price_syp' => $offer->price_syp];
    }

    private function offer(Practice $practice, ?string $id): ?Offer
    {
        return $id === null ? null : $practice->offers()->where('is_active', true)->findOrFail($id);
    }

    /**
     * Two people can ask for the same minute at the same moment. The desk's row is held while the time is checked and taken.
     *
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    private function keep(Practice $practice, CarbonImmutable $start, int $minutes, ?string $doctorId, Closure $write, ?string $besides = null): mixed
    {
        return DB::transaction(function () use ($practice, $start, $minutes, $doctorId, $write, $besides): mixed {
            Practice::query()->whereKey($practice->id)->lockForUpdate()->first(['id']);
            if (! $this->times->has($practice, $start, $minutes, $doctorId, $besides)) {
                throw BusinessException::because('clinic::errors.time_taken', field: 'starts_at');
            }

            return $write();
        });
    }

    /** Copies the booking into the pet's calendar, where reminders come from. */
    private function schedule(Booking $booking): Booking
    {
        $visit = $booking->pet_id === null ? null : Appointment::query()->where('booking_id', $booking->id)->first();
        if (in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Arrived], true) && $booking->pet_id !== null) {
            $visit ??= new Appointment(['booking_id' => $booking->id, 'pet_id' => $booking->pet_id]);
            $visit->fill([
                'kind' => $booking->kind, 'title' => $booking->title, 'starts_at' => $booking->starts_at, 'place' => $booking->practice->name(),
                'status' => AppointmentStatus::Scheduled,
            ]);
            if ($visit->isDirty('starts_at')) {
                $visit->reminded_at = null;
            }
            $visit->save();
        } else {
            $visit?->update(['status' => $booking->status === BookingStatus::Done ? AppointmentStatus::Done : AppointmentStatus::Cancelled]);
        }

        return $booking;
    }

    private function tellClient(Booking $booking, string $what, string $icon): void
    {
        if ($booking->client !== null) {
            $this->notify->handle($booking->client, "clinic::notifications.{$what}", $this->words($booking), "/app/bookings/{$booking->id}", $icon);
        }
    }

    private function tellDesk(Booking $booking, string $what, string $icon): void
    {
        $people = User::query()->whereKey($this->access->people($booking->practice))->get();
        $this->notify->handle($people, "clinic::notifications.{$what}", $this->words($booking), "/desk/{$booking->practice_id}/bookings/{$booking->id}", $icon);
    }

    /** @return array<string, string> */
    private function words(Booking $booking): array
    {
        return [
            'pet' => $booking->petName(), 'title' => $booking->title, 'place' => $booking->practice->name(),
            'date' => $booking->starts_at->toDateString(), 'time' => $booking->starts_at->format('H:i'),
        ];
    }
}
