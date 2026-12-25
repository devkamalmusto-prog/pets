<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Modules\Media\Domain\Media;
use Modules\Media\Infrastructure\Console\PruneMedia;
use Modules\Media\Infrastructure\Console\TransferMedia;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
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
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('files', 'image-plus', fn (): array => [
            Field::number('max_mb', 1, 50)->required()->default(10),
            Field::number('photo_edge', 600, 4000)->required()->default(1600),
            Field::number('thumb_edge', 120, 1200)->required()->default(360),
            Field::number('quality', 40, 95)->required()->default(78),
            Field::number('link_minutes', 5, 1440)->required()->default(20),
        ]));
        $this->commands([PruneMedia::class, TransferMedia::class]);
    }
}
