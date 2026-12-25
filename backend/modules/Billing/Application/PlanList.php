<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Modules\Billing\Domain\Plan;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class PlanList extends ReferenceList
{
    public function key(): string
    {
        return 'plans';
    }

    public function model(): string
    {
        return Plan::class;
    }

    public function ability(): string
    {
        return 'billing.manage';
    }

    public function isPublic(): bool
    {
        return false;
    }

    public function fields(): array
    {
        return [
            Field::translated('name', 60)->required(),
            Field::translated('summary', 160),
            Field::money('price_usd')->required(),
            Field::money('offer_usd', 'lt:price_usd'),
            Field::date('offer_ends_on'),
            Field::number('pet_limit', 1, 10000),
            Field::number('months', 1, 60)->required(),
            Field::longText('features', 1000),
            Field::toggle('is_featured')->required(),
            Field::toggle('is_active')->required(),
            Field::number('sort', max: 999),
        ];
    }
}
