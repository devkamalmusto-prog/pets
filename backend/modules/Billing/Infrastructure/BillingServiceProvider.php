<?php

declare(strict_types=1);

namespace Modules\Billing\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Billing\Application\PaymentMethodList;
use Modules\Billing\Application\PlanList;
use Modules\Billing\Application\Prices;
use Modules\Billing\Domain\ExchangeRate;
use Modules\Billing\Domain\Payment;
use Modules\Billing\Domain\PaymentMethod;
use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Billing\Infrastructure\Console\RemindSubscriptions;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class BillingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Prices::class);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'exchange_rate' => ExchangeRate::class,
            'plan' => Plan::class,
            'payment_method' => PaymentMethod::class,
            'subscription' => Subscription::class,
            'payment' => Payment::class,
        ]);
        $this->app->make(ReferenceRegistry::class)->add(new PlanList, new PaymentMethodList);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('billing', 'credit-card', fn (): array => [
            Field::number('remind_days', 1, 60)->required()->default(5),
            Field::number('newborn_free_days', 0, 365)->required()->default(60),
        ]));
        $this->commands([RemindSubscriptions::class]);
    }
}
