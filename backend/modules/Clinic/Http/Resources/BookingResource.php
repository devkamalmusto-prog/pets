<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Clinic\Domain\Booking;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Booking $resource */
final class BookingResource extends JsonResource
{
    public const array RELATIONS = ['doctor.user.avatar', 'doctor.specialty', 'pet.species', 'pet.breed', 'pet.photo', 'client.avatar', 'bill'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $booking = $this->resource;

        return [
            'id' => $booking->id,
            'practice' => new PracticeResource($this->whenLoaded('practice')),
            'practice_id' => $booking->practice_id,
            'offer_id' => $booking->offer_id,
            'doctor' => $booking->doctor ? new DoctorChoiceResource($booking->doctor) : null,
            'pet' => $booking->pet ? new PetSummaryResource($booking->pet) : null,
            'client' => $booking->client ? [...(new PersonResource($booking->client))->resolve(), 'phone' => $booking->client->phone] : null,
            'guest' => $booking->client_id ? null : ['name' => $booking->guest_name, 'phone' => $booking->guest_phone, 'pet' => $booking->guest_pet],
            'kind' => $booking->kind,
            'icon' => $booking->kind->icon(),
            'title' => $booking->title,
            'price_syp' => $booking->price_syp,
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'days_left' => (int) today()->diffInDays($booking->starts_at->startOfDay()),
            'status' => $booking->status,
            'next' => $booking->status->next(),
            'by_desk' => $booking->by_desk,
            'shares_file' => $booking->shares_file,
            'opens_file' => $booking->opensFile(),
            'notes' => $booking->notes,
            'reply' => $booking->reply,
            'bill' => $booking->bill ? new BillResource($booking->bill) : null,
        ];
    }
}
