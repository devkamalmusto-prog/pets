<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Model;

/**
 * One look for a pet's code. A pet may have many; the main one is shown on its card.
 *
 * @property string $pet_id
 * @property string $name
 * @property array<string, string|null> $look
 * @property bool $is_main
 */
final class QrDesign extends Model
{
    public const int PER_PET = 12;

    protected function casts(): array
    {
        return ['look' => 'array', 'is_main' => 'boolean'];
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
