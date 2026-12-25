<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;

/** The one place that decides whose pet it is. Someone else's pet is "not found", never "forbidden". */
final class PetAccess
{
    /** @param list<string> $with */
    public function managed(User $user, string $petId, array $with = []): Pet
    {
        return $this->query($user)->with($with)->findOrFail($petId);
    }

    /** @return Builder<Pet> */
    public function query(User $user): Builder
    {
        return Pet::query()->managedBy($user);
    }
}
