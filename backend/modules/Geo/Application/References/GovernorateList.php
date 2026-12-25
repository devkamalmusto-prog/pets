<?php

declare(strict_types=1);

namespace Modules\Geo\Application\References;

use Modules\Geo\Domain\Governorate;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Application\SlugGenerator;

final class GovernorateList extends ReferenceList
{
    public function key(): string
    {
        return 'governorates';
    }

    public function model(): string
    {
        return Governorate::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function parent(): string
    {
        return 'country_id';
    }

    public function fields(): array
    {
        return [
            Field::reference('country_id', 'countries', 'countries')->required(),
            Field::translated('name')->required(),
            Field::pin('location'),
            Field::number('sort', max: 999),
        ];
    }

    public function optionColumns(): array
    {
        return ['slug', 'location'];
    }

    public function order(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }

    public function generated(array $fields): array
    {
        return ['slug' => app(SlugGenerator::class)->for(Governorate::class, $fields['name']['en'])];
    }
}
