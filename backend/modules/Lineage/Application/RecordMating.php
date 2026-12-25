<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Lineage\Domain\Mating;
use Modules\Pets\Application\PetCard;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\BusinessException;

/** Writes down a mating, past or planned. With someone else's pet, that owner agrees first. */
final class RecordMating
{
    public function __construct(private readonly CoupleRules $rules, private readonly Notify $notify) {}

    /** @param array{met_on?: string|null, note?: string|null, accept_kinship?: bool} $fields */
    public function ask(User $user, Pet $mine, Pet $other, array $fields, string $field): Mating
    {
        $this->rules->ensure($mine, $other, $fields['accept_kinship'] ?? false, $field);
        $day = isset($fields['met_on']) ? CarbonImmutable::parse($fields['met_on']) : null;
        $own = Pet::query()->managedBy($user)->whereKey($other->id)->exists();
        $mating = $this->write($user, $mine, $other, $day, $fields['note'] ?? null, $own ? RequestStatus::Accepted : RequestStatus::Pending, $field);
        if (! $own) {
            $this->notify->handle($other->owner, 'lineage::notifications.mating_asked', ['person' => $user->name, 'pet' => $mine->name, 'mate' => $other->name], '/app/requests?tab=family', 'heart');
        }

        return $mating;
    }

    /** A marriage both owners already agreed to as an occasion goes into both trees by itself. */
    public function fromMarriage(User $user, Pet $host, Pet $guest, CarbonImmutable $day): void
    {
        $known = Mating::query()->involving($host->id)->involving($guest->id)->where('met_on', $day->toDateString())->exists();
        if (! $known && $this->rules->inOrder($host, $guest) !== null) {
            $this->write($user, $host, $guest, $day, null, RequestStatus::Accepted, 'guest_code');
        }
    }

    public function answer(Mating $mating, bool $approve): void
    {
        if ($mating->status !== RequestStatus::Pending) {
            throw BusinessException::because('pets::errors.already_answered', 409);
        }
        $mating->update(['status' => $approve ? RequestStatus::Accepted : RequestStatus::Declined]);
        $this->refreshCards($mating);
        [$mate, $pet] = $mating->male->owner_id === $mating->answer_by ? [$mating->male, $mating->female] : [$mating->female, $mating->male];
        $this->notify->handle($mating->requester, 'lineage::notifications.mating_'.($approve ? 'accepted' : 'declined'), ['pet' => $pet->name, 'mate' => $mate->name], "/app/pets/{$pet->id}?tab=family", $approve ? 'badge-check' : 'circle-x');
    }

    /** Either owner may change the day while nothing was born of it. */
    public function change(Mating $mating, ?string $day, ?string $note): Mating
    {
        $met = $day === null ? null : CarbonImmutable::parse($day);
        $mating->update(['met_on' => $met, 'expected_on' => $this->expected($mating->female, $met), 'note' => $note, 'reminded_at' => null]);

        return $mating;
    }

    public function remove(Mating $mating): void
    {
        if ($mating->litters()->exists()) {
            throw BusinessException::because('lineage::errors.has_litter', 409);
        }
        $mating->delete();
        $this->refreshCards($mating);
    }

    private function write(User $user, Pet $one, Pet $other, ?CarbonImmutable $day, ?string $note, RequestStatus $status, string $field): Mating
    {
        [$male, $female] = $this->rules->inOrder($one, $other) ?? throw BusinessException::because('lineage::errors.gender_needed', field: $field);
        $same = Mating::query()->where('male_id', $male->id)->where('female_id', $female->id)
            ->where(fn ($q) => $q->where('status', RequestStatus::Pending)->orWhere(fn ($done) => $done->where('status', RequestStatus::Accepted)->where('met_on', $day?->toDateString())));
        if ($same->exists()) {
            throw BusinessException::because('lineage::errors.mating_known', field: $field);
        }

        return DB::transaction(function () use ($user, $male, $female, $other, $day, $note, $status): Mating {
            $mating = Mating::query()->create([
                'male_id' => $male->id, 'female_id' => $female->id, 'requested_by' => $user->id, 'answer_by' => $other->owner_id,
                'status' => $status, 'met_on' => $day, 'expected_on' => $this->expected($female, $day), 'note' => $note,
            ])->refresh();
            $this->refreshCards($mating);

            return $mating;
        });
    }

    private function expected(Pet $female, ?CarbonImmutable $day): ?CarbonImmutable
    {
        $days = $female->species->gestation_days;

        return $day === null || $days === null ? null : $day->addDays($days);
    }

    private function refreshCards(Mating $mating): void
    {
        PetCard::forget($mating->male_id);
        PetCard::forget($mating->female_id);
    }
}
