<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Modules\Directory\Domain\VetApproved;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\PetDoctor;

/** When a vet joins, past visits that owners typed in under the same phone number point to their profile. */
final class LinkKnownVet
{
    public function handle(VetApproved $event): void
    {
        $profile = VetProfile::query()->where('user_id', $event->userId)->first(['id']);

        if ($profile !== null && $event->phone !== null) {
            PetDoctor::query()->whereNull('vet_profile_id')->where('phone', $event->phone)->update(['vet_profile_id' => $profile->id]);
        }
    }
}
