<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Identity\Domain\User;

/** The one place that decides who may act for an organization. Anyone else gets "not found". */
final class OrganizationAccess
{
    public function managed(User $user, string $organizationId): Organization
    {
        return $this->query($user, [MemberRole::Manager])->findOrFail($organizationId);
    }

    /** Approved organizations only: used when a post or a pet is published in the organization's name. */
    public function represented(User $user, string $organizationId): Organization
    {
        return $this->query($user, MemberRole::cases())->where('status', ReviewStatus::Approved)->findOrFail($organizationId);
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
