<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Application;

use Illuminate\Support\Str;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Taxonomy\Domain\Species;

final class SpeciesList extends ReferenceList
{
    public function key(): string
    {
        return 'species';
    }

    public function model(): string
    {
        return Species::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function fields(): array
    {
        return [
            Field::translated('name')->required(),
            Field::icon()->required(),
            Field::number('gestation_days', 1, 700),
            Field::number('sort', max: 999),
        ];
    }

    public function optionColumns(): array
    {
        return ['icon', 'key', 'gestation_days'];
    }

    public function order(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }

    public function generated(array $fields): array
    {
        return ['key' => Str::limit(Str::slug($fields['name']['en'], '_'), 24, '').'_'.Str::lower(Str::random(5))];
    }
}
