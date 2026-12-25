<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Geo\Http\AddressResource;
use Modules\Identity\Domain\User;
use Modules\Media\Http\MediaResource;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Http\Resources\PetSummaryResource;

/**
 * Visitors see the area and who is coming. The street, the pin and open requests are for the pets that take part.
 *
 * @property Occasion $resource
 */
final class OccasionResource extends JsonResource
{
    public const array SUMMARY = ['host.species', 'host.breed', 'host.photo', 'photo', 'governorate', 'city'];

    public const array FULL = [...self::SUMMARY, 'guests.pet.species', 'guests.pet.breed', 'guests.pet.photo'];

    private ?User $member = null;

    public static function forMember(Occasion $occasion, User $user): self
    {
        $resource = new self($occasion);
        $resource->member = $user;

        return $resource;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $occasion = $this->resource;
        $mine = $this->myPets();
        $hosting = in_array($occasion->host_pet_id, $mine, true);
        $seated = $hosting || ($occasion->relationLoaded('guests') && $occasion->guests->contains(
            fn (Guest $guest): bool => $guest->status === RequestStatus::Accepted && in_array($guest->pet_id, $mine, true),
        ));

        return [
            'id' => $occasion->id,
            'slug' => $occasion->slug,
            'kind' => $occasion->kind,
            'icon' => $occasion->kind->icon(),
            'title' => $occasion->title,
            'about' => $occasion->about,
            'photo' => MediaResource::of($occasion->photo),
            'starts_at' => $occasion->starts_at,
            'address' => $seated ? new AddressResource($occasion) : AddressResource::area($occasion),
            'is_public' => $occasion->is_public,
            'is_open' => $occasion->isOpen(),
            'cancelled' => $occasion->cancelled_at !== null,
            'max_guests' => $occasion->max_guests,
            'guests_count' => $occasion->guests_count,
            'host' => new PetSummaryResource($occasion->host),
            'hosting' => $hosting,
            'guests' => $this->whenLoaded('guests', fn () => $occasion->guests
                ->filter(fn (Guest $guest): bool => $guest->status === RequestStatus::Accepted
                    || ($guest->status === RequestStatus::Pending && ($hosting || in_array($guest->pet_id, $mine, true))))
                ->values()->map(fn (Guest $guest): array => [
                    'id' => $guest->id,
                    'status' => $guest->status,
                    'asked_to_join' => $guest->asked_to_join,
                    'mine' => in_array($guest->pet_id, $mine, true),
                    'pet' => new PetSummaryResource($guest->pet),
                ])),
        ];
    }

    /** @return list<string> pets of this occasion that the reader looks after */
    private function myPets(): array
    {
        if ($this->member === null) {
            return [];
        }
        $guests = array_values($this->resource->guests->map(fn (Guest $guest): string => $guest->pet_id)->all());

        /** @var list<string> */
        return Pet::query()->managedBy($this->member)->whereKey([$this->resource->host_pet_id, ...$guests])->pluck('id')->all();
    }
}
