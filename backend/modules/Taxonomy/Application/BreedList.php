<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Application;

use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Application\SlugGenerator;
use Modules\Taxonomy\Domain\Breed;

final class BreedList extends ReferenceList
{
    public function key(): string
    {
        return 'breeds';
    }

    public function model(): string
    {
        return Breed::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function parent(): string
    {
        return 'species_id';
    }

    public function fields(): array
    {
        return [
            Field::reference('species_id', 'species', 'species')->required(),
            Field::translated('name')->required(),
            Field::text('origin_country', 60),
            Field::number('avg_lifespan_years', max: 150),
            Field::longText('genetic_risks', 2000),
            Field::longText('care_guidelines', 5000),
        ];
    }

    public function generated(array $fields): array
    {
        return ['slug' => app(SlugGenerator::class)->for(Breed::class, $fields['name']['en'])];
    }
}
