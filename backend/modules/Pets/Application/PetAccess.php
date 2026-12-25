<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Billing\Application\Allowance;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;

/** The one place that decides whose pet it is. Someone else's pet is "not found", never "forbidden". */
final class PetAccess
{
    public function __construct(private readonly Allowance $allowance) {}

    /** @param list<string> $with */
    public function managed(User $user, string $petId, array $with = []): Pet
    {
        return $this->query($user)->with($with)->findOrFail($petId);
    }

    /**
     * A pet its owner may add to: records, visits, designs and so on belong to a running subscription.
     * Animals in the care of an organization are free.
     *
     * @param  list<string>  $with
     */
    public function writable(User $user, string $petId, array $with = []): Pet
    {
        $pet = $this->managed($user, $petId, $with);
        if ($pet->organization_id === null) {
            $this->allowance->ensureActive($pet->owner);
        }

        return $pet;
    }

    /** Makes sure that many more pets fit in the person's plan. */
    public function ensureRoom(User $user, int $more = 1): void
    {
        $owned = Pet::query()->where('owner_id', $user->id)->whereNull('organization_id')->count();
        $this->allowance->ensureRoomFor($user, $owned + $more);
    }

    /** @return Builder<Pet> */
    public function query(User $user): Builder
    {
        return Pet::query()->managedBy($user);
    }
}
