<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/** Wires a module by convention: migrations, translations, views and routes are found from the module's folder. */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname((string) (new ReflectionClass($this))->getFileName(), 2);

        $this->loadMigrationsFrom($root.'/Infrastructure/Database/Migrations');
        $this->loadTranslationsFrom($root.'/lang', strtolower(basename($root)));
        $this->loadViewsFrom($root.'/views', strtolower(basename($root)));

        $routes = $root.'/Http/routes.php';

        if (is_file($routes) && ! $this->app->routesAreCached()) {
            Route::prefix('api/v1')->middleware('api')->group($routes);
        }
    }
}
