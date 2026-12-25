<?php

declare(strict_types=1);

namespace Modules\Control\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Control\Application\ScreenSettings;
use Modules\Control\Domain\AppRelease;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class ControlServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();
        Relation::morphMap(['app_release' => AppRelease::class]);
        $this->app->make(SettingRegistry::class)->add(...ScreenSettings::groups());
    }
}
