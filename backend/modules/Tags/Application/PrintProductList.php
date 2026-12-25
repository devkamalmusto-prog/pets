<?php

declare(strict_types=1);

namespace Modules\Tags\Application;

use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\PrintProduct;

final class PrintProductList extends ReferenceList
{
    public function key(): string
    {
        return 'print_products';
    }

    public function model(): string
    {
        return PrintProduct::class;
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
            Field::icon()->required(),
            Field::choice('shape', Look::SHAPES)->required(),
            Field::money('price_usd')->required(),
            Field::money('offer_usd', 'lt:price_usd'),
            Field::date('offer_ends_on'),
            Field::toggle('is_active')->required(),
            Field::number('sort', max: 999),
        ];
    }
}
