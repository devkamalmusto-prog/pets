<?php

declare(strict_types=1);

namespace Modules\Geo\Application\References;

use Modules\Geo\Domain\Country;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class CountryList extends ReferenceList
{
    public function key(): string
    {
        return 'countries';
    }

    public function model(): string
    {
        return Country::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function fields(): array
    {
        return [
            Field::translated('name')->required(),
            Field::text('iso_code', 2)->required(),
            Field::text('phone_code', 5)->required(),
        ];
    }
}
