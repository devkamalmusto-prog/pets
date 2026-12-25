<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * @property string $organization_id
 * @property string $user_id
 * @property MemberRole $role
 * @property CarbonImmutable|null $accepted_at
 * @property-read User $user
 * @property-read Organization $organization
 */
final class Member extends Model
{
    protected $table = 'organization_members';

    protected function casts(): array
    {
        return ['role' => MemberRole::class, 'accepted_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
