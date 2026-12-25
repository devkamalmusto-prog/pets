<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;

/** The one place that decides who may act for an organization. Anyone else gets "not found". */
final class OrganizationAccess
{
    public function managed(User $user, string $organizationId): Organization
    {
        return $this->query($user, [MemberRole::Manager])->findOrFail($organizationId);
    }

    /** Acting in the name of an approved place: only someone the manager lets do that. */
    public function represented(User $user, string $organizationId, WorkAbility ...$any): Organization
    {
        $organization = $this->query($user, MemberRole::cases())->where('status', ReviewStatus::Approved)
            ->with(['members' => fn (Relation $members) => $members->where('user_id', $user->id)])->findOrFail($organizationId);
        $member = $organization->members->sole();
        if (array_filter($any, $member->can(...)) === []) {
            throw BusinessException::because('directory::errors.not_allowed', 403);
        }

        return $organization;
    }

    /**
     * @param  list<MemberRole>  $roles
     * @return Builder<Organization>
     */
    private function query(User $user, array $roles): Builder
    {
        return Organization::query()->whereHas('members', fn (Builder $q) => $q
            ->where('user_id', $user->id)->whereNotNull('accepted_at')->whereIn('role', $roles));
    }
}
