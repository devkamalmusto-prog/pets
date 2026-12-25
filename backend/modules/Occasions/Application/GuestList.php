<?php

declare(strict_types=1);

namespace Modules\Occasions\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Lineage\Application\FamilyTree;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\BusinessException;

/** Who comes. Every pet joins with the word of its own owner. */
final class GuestList
{
    private const array SEATED = [RequestStatus::Pending, RequestStatus::Accepted];

    public function __construct(private readonly FamilyTree $family, private readonly Notify $notify) {}

    public function invite(User $host, Occasion $occasion, string $code, bool $acceptKinship = false): Guest
    {
        $pet = QrToken::query()->where('code', mb_strtoupper($code))->whereHas('pet')->with('pet.owner')->first()->pet
            ?? throw BusinessException::because('occasions::errors.no_pet', field: 'guest_code');

        if ($occasion->kind === OccasionKind::Marriage) {
            $this->ensureCouple($occasion, $pet, $acceptKinship);
        }
        $guest = $this->seat($occasion, $pet, askedToJoin: false, field: 'guest_code');

        if ($pet->owner_id === $host->id) {
            return $this->accept($guest);
        }
        $this->notify->handle($pet->owner, 'occasions::notifications.invited', ['pet' => $pet->name, 'host' => $occasion->host->name, 'title' => $occasion->title], "/app/occasions/{$occasion->id}", $occasion->kind->icon());

        return $guest;
    }

    public function join(User $user, Occasion $occasion, Pet $pet): Guest
    {
        if (! $occasion->is_public || $occasion->kind === OccasionKind::Marriage) {
            throw BusinessException::because('occasions::errors.invitation_only', 403);
        }
        $guest = $this->seat($occasion, $pet, askedToJoin: true, field: 'pet_id');

        if ($occasion->host->owner_id === $user->id) {
            return $this->accept($guest);
        }
        $this->notify->handle($occasion->host->owner, 'occasions::notifications.asked', ['pet' => $pet->name, 'title' => $occasion->title], "/app/occasions/{$occasion->id}", $occasion->kind->icon());

        return $guest;
    }

    public function answer(Guest $guest, bool $approve): Guest
    {
        if ($guest->status !== RequestStatus::Pending) {
            throw BusinessException::because('pets::errors.already_answered', 409);
        }

        if ($approve) {
            $this->accept($guest);
        } else {
            $guest->update(['status' => RequestStatus::Declined]);
        }
        $other = $guest->asked_to_join ? $guest->pet->owner : $guest->occasion->host->owner;
        $this->notify->handle($other, 'occasions::notifications.'.($approve ? 'accepted' : 'declined'), ['pet' => $guest->pet->name, 'title' => $guest->occasion->title], "/app/occasions/{$guest->occasion_id}", $approve ? 'badge-check' : 'circle-x');

        return $guest;
    }

    /** Either side may step back before the day. */
    public function leave(Guest $guest): void
    {
        DB::transaction(function () use ($guest): void {
            if ($guest->status === RequestStatus::Accepted) {
                $guest->occasion->decrement('guests_count');
            }
            $guest->update(['status' => RequestStatus::Cancelled]);
        });
    }

    private function accept(Guest $guest): Guest
    {
        return DB::transaction(function () use ($guest): Guest {
            $occasion = Occasion::query()->lockForUpdate()->findOrFail($guest->occasion_id);
            if ($occasion->isFull()) {
                throw BusinessException::because('occasions::errors.full', 409);
            }
            $guest->update(['status' => RequestStatus::Accepted]);
            $occasion->increment('guests_count');

            return $guest;
        });
    }

    private function seat(Occasion $occasion, Pet $pet, bool $askedToJoin, string $field): Guest
    {
        if (! $occasion->isOpen()) {
            throw BusinessException::because('occasions::errors.closed', 409);
        }
        if ($occasion->isFull()) {
            throw BusinessException::because('occasions::errors.full', 409);
        }
        if ($pet->id === $occasion->host_pet_id || $occasion->guests()->where('pet_id', $pet->id)->whereIn('status', self::SEATED)->exists()) {
            throw BusinessException::because('occasions::errors.already_in', field: $field);
        }

        return $occasion->guests()->create(['pet_id' => $pet->id, 'asked_to_join' => $askedToJoin])->refresh()->setRelation('pet', $pet)->setRelation('occasion', $occasion);
    }

    private function ensureCouple(Occasion $occasion, Pet $partner, bool $acceptKinship): void
    {
        $host = $occasion->host;
        if ($occasion->guests()->whereIn('status', self::SEATED)->exists()) {
            throw BusinessException::because('occasions::errors.has_partner', 409);
        }
        if ($partner->species_id !== $host->species_id) {
            throw BusinessException::because('occasions::errors.other_species', field: 'guest_code');
        }
        if ($partner->gender !== null && $partner->gender === $host->gender) {
            throw BusinessException::because('occasions::errors.same_gender', field: 'guest_code');
        }

        $common = $acceptKinship ? null : $this->family->commonAncestors($host, $partner);
        if ($common?->isNotEmpty()) {
            throw BusinessException::because('lineage::errors.kinship', 409, 'guest_code', ['common' => $common->pluck('name')->values()->all()]);
        }
    }
}
