<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Shared\Domain\BusinessException;

final class ChangeStatus
{
    public function handle(Pet $pet, PetStatus $to): Pet
    {
        if ($pet->status === PetStatus::Lost) {
            throw BusinessException::because('pets::errors.close_alert_first', 409);
        }

        $pet->update(['status' => $to]);

        return $pet;
    }
}
