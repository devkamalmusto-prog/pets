<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Lazy loading, silently dropped attributes and missing attributes all throw outside production,
        // so an N+1 query cannot pass the test suite.
        Model::shouldBeStrict(! $this->app->isProduction());
        Relation::requireMorphMap();
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Date::use(CarbonImmutable::class);

        Factory::guessFactoryNamesUsing(static function (string $model): string {
            /** @var class-string<Factory<Model>> $factory */
            $factory = str_replace('\\Domain\\', '\\Infrastructure\\Database\\Factories\\', $model).'Factory';

            return $factory;
        });
    }
}
