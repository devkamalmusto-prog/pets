<?php

declare(strict_types=1);

namespace Modules\Hosting\Application;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Chat\Application\Conversations;
use Modules\Chat\Application\SendMessage;
use Modules\Hosting\Domain\HostProfile;
use Modules\Hosting\Domain\HostStay;
use Modules\Hosting\Domain\StayStatus;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Application\CloseCareStays;
use Modules\Pets\Application\OpenCareStay;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Say;
use Modules\Shared\Domain\BusinessException;

/** From the first question to the day the pet is back home. The two agree on the details in their conversation. */
final class ArrangeStay
{
    public function __construct(
        private readonly OpenCareStay $openCare,
        private readonly CloseCareStays $closeCare,
        private readonly Conversations $conversations,
        private readonly SendMessage $send,
        private readonly Notify $notify,
    ) {}

    /**
     * The owner asks one host, or without a host puts out a call.
     *
     * @param  array<string, mixed>  $fields
     */
    public function ask(User $owner, Pet $pet, ?HostProfile $host, array $fields): HostStay
    {
        $this->ensureFree($pet, $fields['starts_on'], $fields['ends_on']);
        if ($host === null) {
            return HostStay::query()->create([...$fields, 'pet_id' => $pet->id, 'owner_id' => $owner->id, 'status' => StayStatus::Open])->refresh();
        }
        if ($host->user_id === $owner->id) {
            throw BusinessException::because('hosting::errors.yourself', 422);
        }
        if (! $host->is_open || ($host->species !== [] && ! in_array($pet->species_id, $host->species, true))) {
            throw BusinessException::because('hosting::errors.not_taking', 409);
        }

        return $this->open($owner, $host->user, [...$fields, 'pet_id' => $pet->id, 'owner_id' => $owner->id, 'host_id' => $host->user_id, 'price_per_day' => $host->price_per_day, 'status' => StayStatus::Asked], $pet, 'asked');
    }

    /** Someone answers a call: "I can take it." */
    public function offer(User $host, HostStay $call, ?string $message, ?int $price): HostStay
    {
        if ($call->owner_id === $host->id) {
            throw BusinessException::because('hosting::errors.yourself', 422);
        }
        if ($call->status !== StayStatus::Open || $call->ends_on->isPast()) {
            throw BusinessException::because('hosting::errors.call_closed', 409);
        }
        if (HostStay::query()->where('call_id', $call->id)->where('host_id', $host->id)->where('status', StayStatus::Offered)->exists()) {
            throw BusinessException::because('hosting::errors.already_offered', 409);
        }

        return $this->open($host, $call->owner, [
            ...$call->only(['pet_id', 'owner_id', 'governorate_id', 'city_id']), 'starts_on' => $call->starts_on, 'ends_on' => $call->ends_on,
            'call_id' => $call->id, 'host_id' => $host->id, 'message' => $message, 'price_per_day' => $price, 'status' => StayStatus::Offered,
        ], $call->pet, 'offered');
    }

    public function answer(HostStay $stay, bool $approve): HostStay
    {
        $asked = $stay->status === StayStatus::Asked;
        if (! $asked && $stay->status !== StayStatus::Offered) {
            throw BusinessException::because('pets::errors.already_answered', 409);
        }
        DB::transaction(function () use ($stay, $approve): void {
            if (! $approve) {
                $stay->update(['status' => StayStatus::Declined]);

                return;
            }
            $this->ensureRoom($stay);
            $care = $this->openCare->handle($stay->pet, [
                'caretaker_name' => (string) $stay->host?->name, 'caretaker_phone' => $stay->host?->phone,
                'starts_on' => $stay->starts_on->toDateString(), 'ends_on' => $stay->ends_on->toDateString(), 'notes' => $stay->message,
            ]);
            $stay->update(['status' => StayStatus::Accepted, 'care_stay_id' => $care->id]);
            if ($stay->call_id !== null) {
                HostStay::query()->whereKey($stay->call_id)->update(['status' => StayStatus::Settled]);
                HostStay::query()->where('call_id', $stay->call_id)->where('status', StayStatus::Offered)->update(['status' => StayStatus::Declined]);
            }
        });
        $this->tell($asked ? $stay->owner : $stay->host, $approve ? 'accepted' : 'declined', $stay, $approve ? 'badge-check' : 'circle-x');

        return $stay;
    }

    /** Before the pet moves either side may step back. After that the owner says when it is home again. */
    public function cancel(User $by, HostStay $stay): HostStay
    {
        if (! in_array($stay->status, StayStatus::LIVE, true) || ($stay->status === StayStatus::Accepted && $stay->starts_on->isBefore(today()))) {
            throw BusinessException::because('hosting::errors.too_late', 409);
        }
        DB::transaction(function () use ($stay): void {
            $this->endCare($stay);
            $stay->update(['status' => StayStatus::Cancelled]);
            HostStay::query()->where('call_id', $stay->id)->where('status', StayStatus::Offered)->update(['status' => StayStatus::Declined]);
        });
        $this->tell($by->id === $stay->owner_id ? $stay->host : $stay->owner, 'cancelled', $stay, 'circle-x');

        return $stay;
    }

    public function giveBack(HostStay $stay): HostStay
    {
        if ($stay->status !== StayStatus::Accepted || $stay->starts_on->isAfter(today())) {
            throw BusinessException::because('hosting::errors.not_started', 409);
        }
        DB::transaction(function () use ($stay): void {
            $this->endCare($stay);
            $stay->update(['status' => StayStatus::Returned]);
        });
        $this->tell($stay->host, 'returned', $stay, 'house');

        return $stay;
    }

    /** @param array<string, mixed> $fields */
    private function open(User $from, User $to, array $fields, Pet $pet, string $word): HostStay
    {
        $conversation = $this->conversations->withPerson($from, $to);
        $stay = HostStay::query()->create([...$fields, 'conversation_id' => $conversation->id])->refresh();
        $this->send->handle($from, $this->conversations->side($from, $conversation->id), [
            'key' => Str::uuid()->toString(),
            'body' => $fields['message'] ?? null,
            'link' => ['to' => "/app/stays/{$stay->id}", 'title' => Say::in("hosting::messages.card_{$word}", ['pet' => $pet->name, 'from' => $stay->starts_on->toDateString(), 'to' => $stay->ends_on->toDateString()])],
        ]);
        $this->tell($to, $word, $stay, 'house');

        return $stay;
    }

    private function ensureFree(Pet $pet, string $from, string $to): void
    {
        if (HostStay::query()->where('pet_id', $pet->id)->whereIn('status', [StayStatus::Open, StayStatus::Accepted])->where('starts_on', '<=', $to)->where('ends_on', '>=', $from)->exists()) {
            throw BusinessException::because('hosting::errors.days_taken', field: 'starts_on');
        }
    }

    /** A host takes no more pets at a time than they said. */
    private function ensureRoom(HostStay $stay): void
    {
        $most = HostProfile::query()->where('user_id', $stay->host_id)->lockForUpdate()->value('max_pets') ?? 1;
        $there = HostStay::query()->where('host_id', $stay->host_id)->where('status', StayStatus::Accepted)
            ->where('starts_on', '<=', $stay->ends_on)->where('ends_on', '>=', $stay->starts_on)->count();
        if ($there >= $most) {
            throw BusinessException::because('hosting::errors.full', 409);
        }
    }

    private function endCare(HostStay $stay): void
    {
        $care = $stay->careStay()->whereNull('closed_at')->with('pet')->first();
        if ($care !== null) {
            $this->closeCare->one($care);
        }
    }

    private function tell(?User $person, string $key, HostStay $stay, string $icon): void
    {
        if ($person !== null) {
            $this->notify->handle($person, "hosting::notifications.{$key}", [
                'pet' => $stay->pet->name, 'owner' => $stay->owner->name, 'host' => (string) $stay->host?->name,
                'from' => $stay->starts_on->toDateString(), 'to' => $stay->ends_on->toDateString(),
            ], "/app/stays/{$stay->id}", $icon);
        }
    }
}
