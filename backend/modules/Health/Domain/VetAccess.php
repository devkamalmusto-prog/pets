<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A vet's open visit: it starts with the owner's code and closes by itself.
 *
 * @property string $pet_id
 * @property string $vet_user_id
 * @property CarbonImmutable $expires_at
 * @property-read Pet $pet
 */
final class VetAccess extends Model
{
    use Audited;

    protected $table = 'vet_accesses';

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
