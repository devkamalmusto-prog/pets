<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\User;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\ParentRole;
use Modules\Pets\Application\RegisterPet;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;

/** One birth record makes a card for every newborn, with its birth date and family tree already filled in. */
final class RegisterLitter
{
    public function __construct(
        private readonly RegisterPet $registerPet,
        private readonly LinkParent $parents,
        private readonly FamilyTree $tree,
    ) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $user, Pet $dam, array $fields): Litter
    {
        $sire = isset($fields['sire_code']) ? $this->parents->find($fields['sire_code'], ParentRole::Sire, $dam->species_id, 'sire_code') : null;

        if ($sire !== null && ! ($fields['accept_kinship'] ?? false)) {
            $common = $this->tree->commonAncestors($dam, $sire);
            if ($common->isNotEmpty()) {
                throw BusinessException::because('lineage::errors.kinship', 409, 'sire_code', ['common' => $common->pluck('name')->values()->all()]);
            }
        }

        $litter = Litter::query()->create([
            'dam_id' => $dam->id,
            'sire_id' => $sire?->id,
            'born_on' => $fields['born_on'],
            'newborns' => $fields['newborns'],
        ])->refresh();

        if ($sire !== null && $sire->owner_id !== $user->id) {
            $this->parents->ask($user, $sire, ParentRole::Sire, ['litter_id' => $litter->id], $dam->name);

            return $litter;
        }

        return $this->confirm($litter);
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

            return $litter;
        });
    }
}
