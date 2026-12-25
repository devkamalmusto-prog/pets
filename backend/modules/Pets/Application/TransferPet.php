<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Domain\Transfer;
use Modules\Shared\Domain\BusinessException;

/** Both sides agree before a pet changes hands. Its card, records and family tree go with it. */
final class TransferPet
{
    public function __construct(private readonly Notify $notify) {}

    public function offer(Pet $pet, User $from, User $to, ?string $message): Transfer
    {
        if ($to->id === $pet->owner_id) {
            throw BusinessException::because('pets::errors.transfer_to_self', field: 'login');
        }
        if (in_array($pet->status, [PetStatus::Lost, PetStatus::Memorial], true)) {
            throw BusinessException::because('pets::errors.not_transferable', 409);
        }
        if ($pet->transfers()->where('status', RequestStatus::Pending)->exists()) {
            throw BusinessException::because('pets::errors.transfer_pending', 409);
        }

        $transfer = $pet->transfers()->create(['from_user_id' => $from->id, 'to_user_id' => $to->id, 'message' => $message]);
        $this->notify->handle($to, 'pets::notifications.transfer_offered', ['pet' => $pet->name, 'person' => $from->name], '/app/requests', 'handshake');

        return $transfer->refresh();
    }

    public function accept(Transfer $transfer): Pet
    {
        $pet = DB::transaction(function () use ($transfer): Pet {
            $locked = Transfer::query()->lockForUpdate()->findOrFail($transfer->id);
            $this->assertPending($locked);

            $pet = Pet::query()->lockForUpdate()->findOrFail($locked->pet_id);
            $locked->update(['status' => RequestStatus::Accepted]);
            $pet->ownerships()->whereNull('ended_at')->update(['ended_at' => now()]);
            $pet->ownerships()->create(['owner_id' => $locked->to_user_id, 'reason' => 'transfer', 'started_at' => now()]);
            $pet->careStays()->whereNull('closed_at')->update(['closed_at' => now()]);
            $pet->update(['owner_id' => $locked->to_user_id, 'organization_id' => null, 'status' => PetStatus::Active]);

            return $pet;
        });

        $this->notify->handle($transfer->from, 'pets::notifications.transfer_accepted', ['pet' => $pet->name, 'person' => $transfer->to->name], '/app/pets', 'badge-check');

        return $pet;
    }

    public function close(Transfer $transfer, RequestStatus $status): void
    {
        $this->assertPending($transfer);
        $transfer->update(['status' => $status]);

        if ($status === RequestStatus::Declined) {
            $this->notify->handle($transfer->from, 'pets::notifications.transfer_declined', ['pet' => $transfer->pet->name, 'person' => $transfer->to->name], '/app/requests', 'circle-x');
        }
    }

    private function assertPending(Transfer $transfer): void
    {
        if ($transfer->status !== RequestStatus::Pending) {
            throw BusinessException::because('pets::errors.already_answered', 409);
        }
    }
}
