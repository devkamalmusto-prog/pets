<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Modules\Health\Domain\Protocol;
use Modules\Health\Domain\RecordKind;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class ProtocolList extends ReferenceList
{
    public function key(): string
    {
        return 'protocols';
    }

    public function model(): string
    {
        return Protocol::class;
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
            Field::choice('kind', array_column(RecordKind::cases(), 'value'))->required(),
            Field::number('min_age_weeks', max: 520)->required(),
            Field::number('repeat_days', min: 1, max: 3650),
            Field::toggle('is_mandatory')->required(),
        ];
    }

    public function optionColumns(): array
    {
        return ['kind', 'repeat_days'];
    }
}
