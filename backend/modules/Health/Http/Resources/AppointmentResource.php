<?php

declare(strict_types=1);

namespace Modules\Health\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Health\Domain\Appointment;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Appointment $resource */
final class AppointmentResource extends JsonResource
{
    public const array RELATIONS = ['vet.user', 'doctor.vet'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $appointment = $this->resource;

        return [
            'id' => $appointment->id,
            'pet_id' => $appointment->pet_id,
            'kind' => $appointment->kind,
            'icon' => $appointment->kind->icon(),
            'title' => $appointment->title,
            'starts_at' => $appointment->starts_at,
            'days_left' => (int) today()->diffInDays($appointment->starts_at->startOfDay()),
            'status' => $appointment->status,
            'notes' => $appointment->notes,
            'by_vet' => $appointment->vet?->user->name,
            'doctor' => $appointment->doctor ? new DoctorResource($appointment->doctor) : null,
            'place' => $appointment->place,
            'booking_id' => $appointment->booking_id,
            'record_id' => $appointment->record_id,
            'pet' => new PetSummaryResource($this->whenLoaded('pet')),
        ];
    }
}
