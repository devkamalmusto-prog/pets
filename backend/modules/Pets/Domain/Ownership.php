<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $owner_id
 * @property string $reason
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property-read User $owner
 */
final class Ownership extends Model
{
    protected $table = 'pet_ownership_history';

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'ended_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
