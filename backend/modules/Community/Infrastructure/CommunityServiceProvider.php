<?php

declare(strict_types=1);

namespace Modules\Community\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Community\Application\RankPosts;
use Modules\Community\Domain\Comment;
use Modules\Community\Domain\Group;
use Modules\Community\Domain\Post;
use Modules\Community\Domain\Report;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class CommunityServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['post' => Post::class, 'comment' => Comment::class, 'group' => Group::class, 'report' => Report::class]);
        $this->app->make(SettingRegistry::class)->add(RankPosts::settings());
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('community', 'message-circle-heart', fn (): array => [
            Field::number('pets_per_post', 1, 50)->required()->default(10),
            Field::number('photos_per_post', 1, 20)->required()->default(4),
        ], shared: true));
    }
}
