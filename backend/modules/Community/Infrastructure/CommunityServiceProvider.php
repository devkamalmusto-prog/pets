<?php

declare(strict_types=1);

namespace Modules\Community\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Community\Domain\Comment;
use Modules\Community\Domain\Group;
use Modules\Community\Domain\Post;
use Modules\Community\Domain\Report;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class CommunityServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['post' => Post::class, 'comment' => Comment::class, 'group' => Group::class, 'report' => Report::class]);
    }
}
