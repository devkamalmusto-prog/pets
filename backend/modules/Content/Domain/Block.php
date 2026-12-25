<?php

declare(strict_types=1);

namespace Modules\Content\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\Media;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * A section the team adds to the first page.
 *
 * @property string $id
 * @property TranslatedText $title
 * @property TranslatedText|null $body
 * @property string|null $icon
 * @property string|null $picture_id
 * @property TranslatedText|null $button
 * @property string|null $link a page of the site, or an address outside it
 * @property bool $is_shown
 * @property-read Media|null $picture
 */
final class Block extends Model
{
    protected $table = 'site_blocks';

    /** @return BelongsTo<Media, $this> */
    public function picture(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    protected function casts(): array
    {
        return ['title' => TranslatedText::class, 'body' => TranslatedText::class, 'button' => TranslatedText::class, 'is_shown' => 'boolean'];
    }
}
