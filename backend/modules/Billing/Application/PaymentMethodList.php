<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class PaymentMethodList extends ReferenceList
{
    public function key(): string
    {
        return 'payment_methods';
    }

    public function model(): string
    {
        return PaymentMethod::class;
    }

    public function ability(): string
    {
        return 'billing.manage';
    }

    public function fields(): array
    {
        return [
            Field::translated('name', 60)->required(),
            Field::longText('instructions', 500),
            Field::icon()->required(),
            Field::toggle('needs_reference')->required(),
            Field::toggle('is_active')->required(),
            Field::number('sort', max: 999),
        ];
    }

    public function optionColumns(): array
    {
        return ['icon', 'instructions', 'needs_reference'];
    }

    public function options(): Builder
    {
        return $this->query()->where('is_active', true);
    }

    public function order(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }
}
