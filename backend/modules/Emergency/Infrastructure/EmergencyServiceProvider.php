<?php

declare(strict_types=1);

namespace Modules\Emergency\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Emergency\Application\AlertCardSection;
use Modules\Emergency\Application\RecordSighting;
use Modules\Emergency\Domain\LostAlert;
use Modules\Emergency\Domain\Sighting;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\PetSpotted;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class EmergencyServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AlertCardSection::class, CardSection::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['lost_alert' => LostAlert::class, 'sighting' => Sighting::class]);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('alerts', 'siren', fn (): array => [
            Field::number('near_km', 1, 100)->required()->default(5),
            Field::number('wide_km', 1, 500)->required()->default(15),
            Field::number('widen_minutes', 5, 1440)->required()->default(60),
        ]));
        Event::listen(PetSpotted::class, [RecordSighting::class, 'fromScan']);
    }
}
