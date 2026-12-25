<?php

declare(strict_types=1);

namespace Modules\Health\Application;

use Illuminate\Support\Facades\Hash;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\VetAccess;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;

/** The owner shows a short code; the vet types it in; the pet's file opens for a few hours. */
final class VetVisit
{
    public function __construct(private readonly Notify $notify, private readonly Settings $settings) {}

    /** @return array{pin: string, expires_at: string} */
    public function issuePin(Pet $pet): array
    {
        $pin = (string) random_int(100000, 999999);
        $expires = now()->addMinutes($this->settings->int('visits.pin_minutes'));
        $pet->qr->update(['vet_pin_hash' => Hash::make($pin), 'vet_pin_expires_at' => $expires, 'vet_pin_attempts' => 0]);

        return ['pin' => $pin, 'expires_at' => $expires->toIso8601String()];
    }

    public function open(VetProfile $vet, string $code, string $pin): VetAccess
    {
        $qr = QrToken::query()->where('code', mb_strtoupper($code))->whereHas('pet')->with('pet.owner')->first();
        $live = $qr?->vet_pin_expires_at?->isFuture() && $qr->vet_pin_attempts < $this->settings->int('visits.pin_tries');

        if ($qr === null || ! $live || ! Hash::check($pin, (string) $qr->vet_pin_hash)) {
            $qr?->increment('vet_pin_attempts');
            throw BusinessException::because('health::errors.wrong_pin', field: 'pin');
        }

        $qr->update(['vet_pin_hash' => null, 'vet_pin_expires_at' => null]);

        return $this->grant($vet, $qr->pet);
    }

    /** Opens the file for a visit the owner agreed to, with a code or with a booking that shares it. */
    public function grant(VetProfile $vet, Pet $pet): VetAccess
    {
        $access = VetAccess::query()->create([
            'pet_id' => $pet->id,
            'vet_user_id' => $vet->user_id,
            'expires_at' => now()->addHours($this->settings->int('visits.access_hours')),
        ])->refresh();
        $this->notify->handle($pet->owner, 'health::notifications.file_opened', ['pet' => $pet->name, 'vet' => $vet->user->name], "/app/pets/{$pet->id}", 'stethoscope');

        return $access;
    }

    /** @param list<string> $with */
    public function pet(User $vet, string $petId, array $with = []): Pet
    {
        $open = VetAccess::query()->where('vet_user_id', $vet->id)->where('pet_id', $petId)->where('expires_at', '>', now())->exists();

        if (! $open) {
            throw BusinessException::because('health::errors.visit_closed', 403);
        }

        return Pet::query()->with($with)->findOrFail($petId);
    }

    public function profile(User $user): VetProfile
    {
        return VetProfile::query()->approved()->where('user_id', $user->id)->with(['user', 'memberships.organization'])->first()
            ?? throw BusinessException::because('health::errors.not_a_vet', 403);
    }
}
