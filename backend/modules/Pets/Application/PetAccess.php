<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Billing\Application\Allowance;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;

/** The one place that decides whose pet it is. Someone else's pet is "not found", never "forbidden". */
final class PetAccess
{
    public function __construct(private readonly Allowance $allowance, private readonly Settings $settings) {}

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
        $owned = Pet::query()->where('owner_id', $user->id)->whereNull('organization_id')
            ->where(fn (Builder $q) => $q->whereNull('litter_id')->orWhereNull('birth_date')->orWhere('birth_date', '<', $this->newbornSince()))->count();
        $this->allowance->ensureRoomFor($user, $owned + $more);
    }

    /** A litter comes with its dam: its young ones take no room in the plan until they grow up. */
    public function ensureRoomForLitter(User $user, string $bornOn, int $newborns): void
    {
        if ($bornOn < $this->newbornSince()) {
            $this->ensureRoom($user, $newborns);
        } else {
            $this->allowance->ensureActive($user);
        }
    }

    private function newbornSince(): string
    {
        return today()->subDays($this->settings->int('billing.newborn_free_days'))->toDateString();
    }

    /** @return Builder<Pet> */
    public function query(User $user): Builder
    {
        return Pet::query()->managedBy($user);
    }
}
