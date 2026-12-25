<?php

declare(strict_types=1);

namespace Modules\Search\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\Media;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * @property string $type
 * @property string $entity_id
 * @property string $title
 * @property string|null $subtitle
 * @property string $link
 * @property string $icon
 * @property bool $is_verified
 * @property list<string> $marks
 * @property float|null $rating
 * @property-read Media|null $image
 */
final class SearchDocument extends Model
{
    protected $hidden = ['vector', 'normalized'];

    protected function casts(): array
    {
        return ['location' => GeoPoint::class, 'is_verified' => 'boolean', 'marks' => 'array', 'rating' => 'float', 'born_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Media, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
