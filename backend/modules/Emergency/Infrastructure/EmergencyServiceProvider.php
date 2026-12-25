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
        Event::listen(PetSpotted::class, [RecordSighting::class, 'fromScan']);
    }
}
