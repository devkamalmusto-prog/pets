<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Support\Facades\DB;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\VetApproved;
use Modules\Directory\Domain\VetProfile;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

final class ReviewProfile
{
    public function __construct(private readonly Notify $notify) {}

    public function handle(Organization|VetProfile $profile, ReviewStatus $decision, ?string $note): void
    {
        DB::transaction(function () use ($profile, $decision, $note): void {
            $profile->review($decision, $note);

            if ($profile instanceof VetProfile) {
                $this->syncRole($profile->user, $decision);
                if ($decision === ReviewStatus::Approved) {
                    VetApproved::dispatch($profile->user_id, $profile->phone ?? $profile->user->phone);
                }
            }
        });

        $person = $profile instanceof VetProfile ? $profile->user : $profile->creator;
        if ($person instanceof User) {
            $this->notify->handle(
                $person,
                "directory::notifications.{$profile->getMorphClass()}_{$decision->value}",
                ['name' => $profile instanceof VetProfile ? $person->name : $profile->name, 'note' => (string) $note],
                $profile instanceof VetProfile ? '/app/profile?tab=vet' : "/org/{$profile->id}",
                $decision === ReviewStatus::Approved ? 'badge-check' : 'circle-alert',
            );
        }
    }

    /** Staff roles keep their own role: only "owner" and "vet" swap places here. */
    private function syncRole(User $user, ReviewStatus $decision): void
    {
        [$from, $to] = $decision === ReviewStatus::Approved ? [Role::OWNER, Role::VET] : [Role::VET, Role::OWNER];

        if ($user->role->key === $from) {
            $user->update(['role_id' => Role::idOf($to)]);
        }
    }
}
