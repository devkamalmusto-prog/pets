<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Clinic\Domain\Practice;
use Modules\Geo\Http\AddressResource;
use Modules\Media\Http\MediaResource;

/**
 * A desk as clients and its own people see it. Needs Practice::RELATIONS loaded.
 *
 * @property Practice $resource
 */
final class PracticeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $practice = $this->resource;
        $organization = $practice->organization;
        $at = $organization ? $organization->mainBranch : $practice->vet;

        return [
            'id' => $practice->id,
            'type' => $organization ? 'organization' : 'vet',
            'profile_id' => $practice->organization_id ?? $practice->vet_profile_id,
            'name' => $practice->name(),
            'link' => $practice->link(),
            'icon' => $organization ? $organization->kind->icon() : 'stethoscope',
            'picture' => MediaResource::of($organization ? $organization->logo : $practice->vet?->user->avatar),
            'phone' => $organization->phone ?? $practice->vet?->phone,
            'address' => $at ? new AddressResource($at) : null,
            'rating' => ($organization ?? $practice->vet)?->rating(),
            'is_open' => $practice->is_open,
            'confirms_itself' => $practice->confirms_itself,
            'days_ahead' => $practice->days_ahead,
            'note' => $practice->note,
        ];
    }

    /** @return array<string, mixed> what only the people of the desk change */
    public static function settings(Practice $practice): array
    {
        return [
            'hours' => (object) $practice->week(),
            'days_off' => $practice->days_off ?? [],
            'slot_minutes' => $practice->slot_minutes,
            'capacity' => $practice->capacity,
            'notice_hours' => $practice->notice_hours,
        ];
    }
}
