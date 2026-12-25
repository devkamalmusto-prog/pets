<?php

declare(strict_types=1);

namespace Modules\Emergency\Application;

use Illuminate\Support\Facades\DB;
use Modules\Emergency\Domain\AlertStatus;
use Modules\Emergency\Domain\LostAlert;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;

final class ReportLost
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * The card turns red as soon as this returns; the neighbours are told from the queue.
     *
     * @param  array<string, mixed>  $fields
     */
    public function open(Pet $pet, User $reporter, array $fields): LostAlert
    {
        if (LostAlert::query()->active()->where('pet_id', $pet->id)->exists()) {
            throw BusinessException::because('emergency::errors.already_lost', 409);
        }

        $alert = DB::transaction(function () use ($pet, $reporter, $fields): LostAlert {
            $pet->update(['status' => PetStatus::Lost]);

            return LostAlert::query()->create([...$fields, 'pet_id' => $pet->id, 'reported_by' => $reporter->id])->refresh();
        });

        [$near, $wide] = [$this->settings->int('alerts.near_km'), $this->settings->int('alerts.wide_km')];
        BroadcastAlert::dispatch($alert->id, $near, 0)->afterCommit();
        BroadcastAlert::dispatch($alert->id, $wide, $near)
            ->delay(now()->addMinutes($this->settings->int('alerts.widen_minutes')))->afterCommit();

        return $alert;
    }

    public function close(LostAlert $alert, AlertStatus $outcome): void
    {
        DB::transaction(function () use ($alert, $outcome): void {
            $alert->update(['status' => $outcome, 'resolved_at' => now()]);
            $alert->pet->update(['status' => PetStatus::Active]);
        });
    }
}
