<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Contracts\Reportable;
use Modules\Shared\Domain\Model;

/**
 * @property string $post_id
 * @property string $user_id
 * @property string $body
 * @property string|null $parent_id the comment it answers
 * @property-read User $user
 * @property-read Post $post
 * @property-read Collection<int, Comment> $replies
 */
final class Comment extends Model implements Reportable
{
    protected $table = 'post_comments';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return HasMany<self, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    public function reportedText(): string
    {
        return $this->body;
    }

    /** Posts and comments are out in the open. */
    public function isSeenBy(string $userId): bool
    {
        return true;
    }

    public function takeDown(): void
    {
        $this->delete();
    }
}
