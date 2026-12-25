<?php

declare(strict_types=1);

namespace Modules\Pets\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\AdoptionRequest;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\Ownership;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetChanged;
use Modules\Pets\Domain\QrScan;
use Modules\Pets\Domain\QrToken;
use Modules\Pets\Domain\Transfer;
use Modules\Pets\Infrastructure\Console\SyncCareStays;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class PetsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PetCard::class, fn () => new PetCard($this->app->tagged(CardSection::TAG), $this->app->make(PlatformCache::class)));
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'pet' => Pet::class,
            'qr_token' => QrToken::class,
            'qr_scan' => QrScan::class,
            'ownership' => Ownership::class,
            'transfer' => Transfer::class,
            'adoption_request' => AdoptionRequest::class,
            'care_stay' => CareStay::class,
        ]);

        Pet::protectBy('pastOwnerships');
        Event::listen(PetChanged::class, static fn (PetChanged $event) => PetCard::forget($event->petId));
        $this->commands([SyncCareStays::class]);
    }
}
