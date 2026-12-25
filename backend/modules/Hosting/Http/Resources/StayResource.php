<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Hosting\Domain\HostStay;
use Modules\Hosting\Domain\StayStatus;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property HostStay $resource */
final class StayResource extends JsonResource
{
    public const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'owner.avatar', 'host.avatar', 'governorate', 'city', 'careStay'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $stay = $this->resource;
        $me = $request->user('sanctum')?->getKey();
        $agreed = in_array($stay->status, [StayStatus::Accepted, StayStatus::Returned], true) && in_array($me, [$stay->owner_id, $stay->host_id], true);

        return [
            'id' => $stay->id,
            'pet' => new PetSummaryResource($stay->pet),
            'owner' => $this->person($stay->owner, $agreed),
            'host' => $stay->host ? $this->person($stay->host, $agreed) : null,
            'side' => $me === $stay->owner_id ? 'owner' : ($me === $stay->host_id ? 'host' : null),
            'status' => $stay->status,
            'my_turn' => ($stay->status === StayStatus::Asked && $me === $stay->host_id) || ($stay->status === StayStatus::Offered && $me === $stay->owner_id),
            'starts_on' => $stay->starts_on->toDateString(),
            'ends_on' => $stay->ends_on->toDateString(),
            'days' => $stay->days(),
            'message' => $stay->message,
            'price_per_day' => $stay->price_per_day,
            'total' => $stay->price_per_day === null ? null : $stay->price_per_day * $stay->days(),
            'area' => implode('، ', array_filter([(string) $stay->governorate?->name, (string) $stay->city?->name])),
            'conversation_id' => $me !== null && in_array($me, [$stay->owner_id, $stay->host_id], true) ? $stay->conversation_id : null,
            // Everything the pet needs, for the days it is with the host.
            'guide' => $agreed && $stay->careStay?->isOpen() ? "/care/{$stay->careStay->token}" : null,
            'offers' => $stay->offers_count ?? 0,
            'created_at' => $stay->created_at,
        ];
    }

    /** @return array<string, mixed> */
    private function person(User $person, bool $agreed): array
    {
        return [...(new PersonResource($person))->resolve(), 'phone' => $agreed ? $person->phone : null];
    }
}
