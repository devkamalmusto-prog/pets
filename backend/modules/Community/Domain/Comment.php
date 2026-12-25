<?php

declare(strict_types=1);

namespace Modules\Community\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * @property string $post_id
 * @property string $user_id
 * @property string $body
 * @property-read User $user
 * @property-read Post $post
 */
final class Comment extends Model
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
}
