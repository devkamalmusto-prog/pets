<?php

declare(strict_types=1);

namespace Modules\Ratings\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * What someone thought of a visit or a stay. Each one is rated once, by the person who had it.
 *
 * @property string $author_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $about_type
 * @property string $about_id
 * @property int $stars
 * @property string|null $words
 * @property string|null $reply
 * @property CarbonImmutable|null $replied_at
 * @property-read User $author
 * @property-read Model|null $subject
 */
final class Rating extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['stars' => 'integer', 'replied_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
