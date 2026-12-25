<?php

declare(strict_types=1);

namespace Modules\Occasions\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\Model;

/**
 * @property string $occasion_id
 * @property string $pet_id
 * @property bool $asked_to_join the guest asked; otherwise the host invited
 * @property RequestStatus $status
 * @property-read Occasion $occasion
 * @property-read Pet $pet
 */
final class Guest extends Model
{
    protected $table = 'occasion_guests';

    protected function casts(): array
    {
        return ['asked_to_join' => 'boolean', 'status' => RequestStatus::class];
    }

    /** @return BelongsTo<Occasion, $this> */
    public function occasion(): BelongsTo
    {
        return $this->belongsTo(Occasion::class);
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
