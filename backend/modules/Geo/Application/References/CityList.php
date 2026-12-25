<?php

declare(strict_types=1);

namespace Modules\Geo\Application\References;

use Modules\Geo\Domain\City;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Application\SlugGenerator;

final class CityList extends ReferenceList
{
    public function key(): string
    {
        return 'cities';
    }

    public function model(): string
    {
        return City::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function parent(): string
    {
        return 'governorate_id';
    }

    public function fields(): array
    {
        return [
            Field::reference('governorate_id', 'governorates', 'governorates')->required(),
            Field::translated('name')->required(),
            Field::pin('location'),
            Field::number('sort', max: 999),
        ];
    }

    public function optionColumns(): array
    {
        return ['location'];
    }

    public function order(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }

    public function generated(array $fields): array
    {
        return ['slug' => app(SlugGenerator::class)->for(City::class, $fields['name']['en'])];
    }
}
