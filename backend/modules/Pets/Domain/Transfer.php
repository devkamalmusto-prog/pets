<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $from_user_id
 * @property string $to_user_id
 * @property string|null $message
 * @property RequestStatus $status
 * @property-read Pet $pet
 * @property-read User $from
 * @property-read User $to
 */
final class Transfer extends Model
{
    use Audited;

    protected $table = 'pet_transfers';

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
    public function from(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function to(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
