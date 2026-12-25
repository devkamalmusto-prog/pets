<?php

declare(strict_types=1);

namespace Modules\Directory\Application\References;

use Modules\Directory\Domain\Specialty;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class SpecialtyList extends ReferenceList
{
    public function key(): string
    {
        return 'specialties';
    }

    public function model(): string
    {
        return Specialty::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function fields(): array
    {
        return [Field::translated('name')->required()];
    }
}
