<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Modules\Media\Domain\Media;
use Modules\Media\Infrastructure\Console\PruneMedia;
use Modules\Media\Infrastructure\Console\TransferMedia;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class MediaServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ImageManager::class, fn () => new ImageManager(new Driver));
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['media' => Media::class]);
        $this->commands([PruneMedia::class, TransferMedia::class]);
    }
}
