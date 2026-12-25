<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\Mating;
use Modules\Lineage\Domain\ParentRole;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Application\RegisterPet;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;

/** One birth record makes a card for every newborn, with its birth date and family tree already filled in. */
final class RegisterLitter
{
    public function __construct(
        private readonly RegisterPet $registerPet,
        private readonly LinkParent $parents,
        private readonly CoupleRules $rules,
        private readonly Notify $notify,
    ) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $user, Pet $dam, array $fields): Litter
    {
        $mating = isset($fields['mating_id'])
            ? Mating::query()->where('female_id', $dam->id)->where('status', RequestStatus::Accepted)->whereKey((string) $fields['mating_id'])->with('male')->firstOrFail() : null;
        $sire = $mating->male ?? (isset($fields['sire_code']) ? $this->parents->find($fields['sire_code'], ParentRole::Sire, $dam->species_id, 'sire_code') : null);
        if ($sire !== null && $mating === null) {
            $this->rules->ensure($dam, $sire, (bool) ($fields['accept_kinship'] ?? false), 'sire_code');
        }

        $litter = Litter::query()->create([
            'dam_id' => $dam->id,
            'sire_id' => $sire?->id,
            'mating_id' => $mating?->id,
            'born_on' => $fields['born_on'],
            'newborns' => $fields['newborns'],
        ])->refresh();

        // An agreed mating already answers who the father is.
        if ($sire !== null && $mating === null && $sire->owner_id !== $user->id) {
            $this->parents->ask($user, $sire, ParentRole::Sire, ['litter_id' => $litter->id], $dam->name, $sire->owner);

            return $litter;
        }
        $this->confirm($litter);
        if ($sire !== null && $sire->owner_id !== $user->id) {
            $this->notify->handle($sire->owner, 'lineage::notifications.born', ['pet' => $sire->name, 'mate' => $dam->name, 'count' => count($fields['newborns'])], "/app/pets/{$sire->id}?tab=family", 'baby');
        }

        return $litter;
    }

    public function confirm(Litter $litter): Litter
    {
        return DB::transaction(function () use ($litter): Litter {
            $dam = $litter->dam;

            foreach ($litter->newborns as $newborn) {
                $this->registerPet->handle($dam->owner, [
                    'name' => $newborn['name'],
                    'gender' => $newborn['gender'] ?? null,
                    'species_id' => $dam->species_id,
                    'breed_id' => $dam->breed_id,
                    'birth_date' => $litter->born_on,
                    'governorate_id' => $dam->governorate_id,
                    'city_id' => $dam->city_id,
                    'sire_id' => $litter->sire_id,
                    'dam_id' => $dam->id,
                    'litter_id' => $litter->id,
                ], 'born');
            }
            $litter->update(['confirmed_at' => now()]);
            PetCard::forget($dam->id);
            if ($litter->sire_id !== null) {
                PetCard::forget($litter->sire_id);
            }

            return $litter;
        });
    }
}
