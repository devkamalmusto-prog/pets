<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Illuminate\Database\Eloquent\Collection;
use Modules\Clinic\Domain\Practice;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\Member;
use Modules\Directory\Domain\OrganizationKind;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Domain\User;

/** Decides who sits at which desk. A vet has a desk of their own, and a place gives its people the parts it chooses. */
final class PracticeAccess
{
    /** Places that see animals by appointment. */
    private const array KINDS = [OrganizationKind::Clinic, OrganizationKind::Grooming, OrganizationKind::Training, OrganizationKind::Hotel];

    public function __construct(private readonly OrganizationAccess $organizations) {}

    public function desk(User $user, string $practiceId, WorkAbility $ability): Practice
    {
        $practice = Practice::query()->with(Practice::RELATIONS)->findOrFail($practiceId);
        if ($practice->organization_id !== null) {
            $this->organizations->represented($user, $practice->organization_id, $ability);
        } else {
            abort_unless($practice->vet?->user_id === $user->id && $practice->vet->isApproved(), 404);
        }

        return $practice;
    }

    /**
     * Every desk the person works at. A desk appears the first time someone looks for it.
     *
     * @return Collection<int, Practice>
     */
    public function mine(User $user): Collection
    {
        $vet = VetProfile::query()->approved()->where('user_id', $user->id)->first(['id']);
        $places = $this->memberships($user)->pluck('organization_id');
        if ($vet !== null) {
            Practice::query()->createOrFirst(['vet_profile_id' => $vet->id]);
        }
        foreach ($places as $id) {
            Practice::query()->createOrFirst(['organization_id' => $id]);
        }

        return Practice::query()->with(Practice::RELATIONS)
            ->where(fn ($q) => $q->where('vet_profile_id', $vet?->id)->whereNotNull('vet_profile_id'))->orWhereIn('organization_id', $places)
            ->orderBy('id')->get();
    }

    /** @return list<WorkAbility> */
    public function abilities(User $user, Practice $practice): array
    {
        return $practice->organization_id === null
            ? WorkAbility::cases()
            : ($this->memberships($user)->firstWhere('organization_id', $practice->organization_id)?->allowed() ?? []);
    }

    /** @return list<string> ids of the people who are told about bookings */
    public function people(Practice $practice, WorkAbility $ability = WorkAbility::Desk): array
    {
        return $practice->organization === null ? [(string) $practice->vet?->user_id] : $practice->organization->team($ability);
    }

    /**
     * The doctors a client can choose at this desk.
     *
     * @return Collection<int, VetProfile>
     */
    public function doctors(Practice $practice): Collection
    {
        return VetProfile::query()->approved()->with(['user.avatar', 'specialty'])
            ->when(
                $practice->organization_id === null,
                fn ($q) => $q->whereKey($practice->vet_profile_id),
                fn ($q) => $q->whereIn('user_id', Member::query()->where('organization_id', $practice->organization_id)->whereNotNull('accepted_at')->select('user_id')),
            )->orderBy('id')->limit(30)->get();
    }

    /** @return Collection<int, Member> */
    private function memberships(User $user): Collection
    {
        return Member::query()->where('user_id', $user->id)->whereNotNull('accepted_at')
            ->whereHas('organization', fn ($q) => $q->where('status', ReviewStatus::Approved)->whereIn('kind', self::KINDS))->get();
    }
}
