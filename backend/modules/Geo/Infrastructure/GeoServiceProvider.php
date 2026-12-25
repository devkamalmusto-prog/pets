<?php

declare(strict_types=1);

namespace Modules\Geo\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Modules\Geo\Application\References\CityList;
use Modules\Geo\Application\References\CountryList;
use Modules\Geo\Application\References\GovernorateList;
use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Country;
use Modules\Geo\Domain\Governorate;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class GeoServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        /** The same address on every table that has one: governorate, area, district, street, map pin. */
        Blueprint::macro('addressColumns', function (): void {
            /** @var Blueprint $this */
            $this->foreignUuid('governorate_id')->nullable()->index()->constrained();
            $this->foreignUuid('city_id')->nullable()->index()->constrained();
            $this->string('district', 80)->nullable();
            $this->string('address', 200)->nullable();
            $this->geography('location', 'point', 4326)->nullable();
            $this->spatialIndex('location');
        });
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['country' => Country::class, 'governorate' => Governorate::class, 'city' => City::class]);

        $this->app->make(ReferenceRegistry::class)->add(new CountryList, new GovernorateList, new CityList);
    }
}
