<?php

declare(strict_types=1);

namespace Modules\Lineage\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Lineage\Application\FamilyCardSection;
use Modules\Lineage\Domain\Litter;
use Modules\Lineage\Domain\Mating;
use Modules\Lineage\Domain\ParentClaim;
use Modules\Lineage\Domain\WrittenRelative;
use Modules\Lineage\Infrastructure\Console\RemindBirths;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class LineageServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(FamilyCardSection::class, CardSection::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['litter' => Litter::class, 'parent_claim' => ParentClaim::class, 'written_relative' => WrittenRelative::class, 'mating' => Mating::class]);

        $this->app->make(SettingRegistry::class)->add(new SettingGroup('family', 'network', fn (): array => [
            Field::number('written_per_pet', 5, 500)->required()->default(60),
        ]));

        // A pet that appears in another pet's family tree can never be erased.
        Pet::resolveRelationUsing('fathered', fn (Pet $pet) => $pet->hasMany(Pet::class, 'sire_id'));
        Pet::resolveRelationUsing('mothered', fn (Pet $pet) => $pet->hasMany(Pet::class, 'dam_id'));
        Pet::resolveRelationUsing('litters', fn (Pet $pet) => $pet->hasMany(Litter::class, 'dam_id'));
        Pet::resolveRelationUsing('matedAsMale', fn (Pet $pet) => $pet->hasMany(Mating::class, 'male_id'));
        Pet::resolveRelationUsing('matedAsFemale', fn (Pet $pet) => $pet->hasMany(Mating::class, 'female_id'));
        array_map(Pet::protectBy(...), ['fathered', 'mothered', 'litters', 'matedAsMale', 'matedAsFemale']);
        $this->commands([RemindBirths::class]);
    }
}
