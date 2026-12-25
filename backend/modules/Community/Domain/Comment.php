<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Contracts\Reportable;
use Modules\Shared\Domain\Model;

/**
 * @property string $post_id
 * @property string $user_id
 * @property string $body
 * @property-read User $user
 * @property-read Post $post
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
