<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Support\Facades\DB;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\PetStatus;

/** A stay ends by itself on its last day; the pet's status follows. */
final class CloseCareStays
{
    public function one(CareStay $stay): void
    {
        DB::transaction(function () use ($stay): void {
            $stay->update(['closed_at' => now()]);
            if ($stay->pet->status === PetStatus::InCare) {
                $stay->pet->update(['status' => PetStatus::Active]);
            }
        });
    }

    /** Opens the stays that start today and closes those that ended. */
    public function daily(): void
    {
        CareStay::query()->whereNull('closed_at')->where('ends_on', '<', today())->whereHas('pet')->with('pet')
            ->lazyById(200)->each(fn (CareStay $stay) => $this->one($stay));

        CareStay::query()->open()->whereRelation('pet', 'status', PetStatus::Active)->with('pet')
            ->lazyById(200)->each(fn (CareStay $stay) => $stay->pet->update(['status' => PetStatus::InCare]));
    }
}
