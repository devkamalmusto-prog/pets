<?php

declare(strict_types=1);

namespace Modules\Chat\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property TranslatedText $name
 * @property string $icon
 * @property int $sort_order
 */
final class StickerPack extends Model implements HasDependents
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class];
    }

    public function dependents(): array
    {
        return ['stickers'];
    }

    /** @return HasMany<Sticker, $this> */
    public function stickers(): HasMany
    {
        return $this->hasMany(Sticker::class, 'pack_id');
    }
}
