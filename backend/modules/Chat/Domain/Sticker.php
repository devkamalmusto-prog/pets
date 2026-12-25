<?php

declare(strict_types=1);

namespace Modules\Chat\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\Media;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property TranslatedText $name
 * @property string $pack_id
 * @property string $picture_id
 * @property int $sort_order
 * @property-read Media $picture
 */
final class Sticker extends Model
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class];
    }

    /** @return BelongsTo<Media, $this> */
    public function picture(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
