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
 * @property list<string>|null $abilities chosen by the manager; empty means what the role gives
 * @property CarbonImmutable|null $accepted_at
 * @property-read User $user
 * @property-read Organization $organization
 */
final class Member extends Model
{
    protected $table = 'organization_members';

    protected function casts(): array
    {
        return ['role' => MemberRole::class, 'abilities' => 'array', 'accepted_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        self::saved(static fn (self $member) => TeamChanged::dispatch($member->organization_id, $member->user_id, $member->accepted_at === null ? [] : $member->allowed()));
        self::deleted(static fn (self $member) => TeamChanged::dispatch($member->organization_id, $member->user_id, []));
    }

    /** @return list<WorkAbility> */
    public function allowed(): array
    {
        return $this->abilities === null || $this->role === MemberRole::Manager
            ? $this->role->abilities()
            : array_values(array_filter(array_map(WorkAbility::tryFrom(...), $this->abilities)));
    }

    public function can(WorkAbility $ability): bool
    {
        return $this->accepted_at !== null && in_array($ability, $this->allowed(), true);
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
