<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Support\Str;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Shared\Domain\BusinessException;

/** Hands a pet to someone for some days. They get a link to its care guide, and the card says it is in care. */
final class OpenCareStay
{
    /** @param array<string, mixed> $fields caretaker_name, caretaker_phone, starts_on, ends_on, notes */
    public function handle(Pet $pet, array $fields): CareStay
    {
        $overlaps = $pet->careStays()->whereNull('closed_at')->where('starts_on', '<=', $fields['ends_on'])->where('ends_on', '>=', $fields['starts_on'])->exists();
        if ($overlaps) {
            throw BusinessException::because('pets::errors.care_overlap', field: 'starts_on');
        }
        $stay = $pet->careStays()->create([...$fields, 'token' => Str::random(32)])->refresh();
        if ($stay->isOpen() && $pet->status === PetStatus::Active) {
            $pet->update(['status' => PetStatus::InCare]);
        }

        return $stay;
    }
}
