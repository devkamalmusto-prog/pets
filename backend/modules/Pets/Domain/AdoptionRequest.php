<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $user_id
 * @property string $message
 * @property RequestStatus $status
 * @property-read Pet $pet
 * @property-read User $user
 */
final class AdoptionRequest extends Model
{
    protected function casts(): array
    {
        return ['status' => RequestStatus::class];
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
