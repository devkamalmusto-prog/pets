<?php

declare(strict_types=1);

namespace Modules\Directory\Application\References;

use Modules\Directory\Domain\Service;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class ServiceList extends ReferenceList
{
    public function key(): string
    {
        return 'services';
    }

    public function model(): string
    {
        return Service::class;
    }

    public function ability(): string
    {
        return 'reference.manage';
    }

    public function fields(): array
    {
        return [Field::translated('name')->required(), Field::icon()->required()];
    }

    public function optionColumns(): array
    {
        return ['icon'];
    }
}
