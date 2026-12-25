<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\Media;

/**
 * A code drawn in a chosen look, with the pictures its owner put into it.
 *
 * @property array<string, string|int|null> $look
 * @property string|null $picture_id
 * @property string|null $backdrop_id
 * @property-read Media|null $picture
 * @property-read Media|null $backdrop
 */
trait HasLook
{
    public const array PICTURES = ['picture', 'backdrop'];

    /**
     * The picture in the middle of the code.
     *
     * @return BelongsTo<Media, $this>
     */
    public function picture(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * The picture behind everything.
     *
     * @return BelongsTo<Media, $this>
     */
    public function backdrop(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
