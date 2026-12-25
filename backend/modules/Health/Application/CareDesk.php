<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Illuminate\Http\Request;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\WrittenByVet;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;

/**
 * One schedule, two doors. An owner comes in through their pets, a vet through the visit opened with the pet's code.
 * Each side changes only what it wrote itself.
 */
final class CareDesk
{
    public function __construct(private readonly PetAccess $owners, private readonly VetVisit $visits) {}

    /** The vet at the desk, or null when it is the owner. */
    public function vet(Request $request): ?VetProfile
    {
        return $request->is('api/v1/vet/*') ? $this->visits->profile($request->user()) : null;
    }

    public function pet(Request $request, string $petId): Pet
    {
        return $this->vet($request) ? $this->visits->pet($request->user(), $petId) : $this->owners->managed($request->user(), $petId);
    }

    public function writablePet(Request $request, string $petId): Pet
    {
        return $this->vet($request) ? $this->visits->pet($request->user(), $petId, ['owner']) : $this->owners->writable($request->user(), $petId, ['owner']);
    }

    public function ensureAuthor(Request $request, WrittenByVet $entry): void
    {
        if ($entry->vetProfileId() !== $this->vet($request)?->id) {
            throw BusinessException::because('health::errors.not_author', 403);
        }
    }
}
