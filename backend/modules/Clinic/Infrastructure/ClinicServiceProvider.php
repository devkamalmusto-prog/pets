<?php

declare(strict_types=1);

namespace Modules\Clinic\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Clinic\Application\CancelStruckVisit;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\Offer;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Domain\Receipt;
use Modules\Health\Domain\BookedVisitCancelled;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class ClinicServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'practice' => Practice::class, 'offer' => Offer::class, 'booking' => Booking::class, 'bill' => Bill::class, 'receipt' => Receipt::class,
        ]);

        Event::listen(BookedVisitCancelled::class, CancelStruckVisit::class);

        $this->app->make(SettingRegistry::class)->add(new SettingGroup('clinic', 'calendar-check', fn (): array => [
            Field::number('open_bookings', 1, 50)->required()->default(5),
        ]));
    }
}
