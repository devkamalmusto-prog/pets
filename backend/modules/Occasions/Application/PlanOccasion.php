<?php

declare(strict_types=1);

namespace Modules\Occasions\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Occasions\Domain\Guest;
use Modules\Occasions\Domain\Occasion;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Application\SlugGenerator;
use Modules\Shared\Domain\BusinessException;

final class PlanOccasion
{
    public function __construct(private readonly SlugGenerator $slugs, private readonly GuestList $guests, private readonly Notify $notify) {}

    /** @param array<string, mixed> $fields */
    public function create(User $user, Pet $host, array $fields): Occasion
    {
        return DB::transaction(function () use ($user, $host, $fields): Occasion {
            $occasion = Occasion::query()->create([
                ...Arr::except($fields, ['guest_code', 'accept_kinship', 'host_pet_id']),
                'host_pet_id' => $host->id,
                'slug' => $this->slugs->for(Occasion::class, $fields['title']),
            ])->refresh();

            if ($occasion->kind === OccasionKind::Marriage) {
                $this->guests->invite($user, $occasion, $fields['guest_code'], (bool) ($fields['accept_kinship'] ?? false));
            }

            return $occasion;
        });
    }

    /** @param array<string, mixed> $fields */
    public function change(Occasion $occasion, array $fields): Occasion
    {
        $this->ensureOpen($occasion);
        $occasion->fill(Arr::except($fields, ['guest_code', 'accept_kinship', 'host_pet_id', 'kind']));
        $moved = $occasion->isDirty(['starts_at', 'address', 'location', 'governorate_id', 'city_id']);
        if ($moved) {
            $occasion->reminded_at = null;
        }
        $occasion->save();
        if ($moved) {
            $this->tellGuests($occasion, 'changed', 'calendar-clock');
        }

        return $occasion;
    }

    public function cancel(Occasion $occasion): void
    {
        $this->ensureOpen($occasion);
        $occasion->update(['cancelled_at' => now()]);
        $this->tellGuests($occasion, 'cancelled', 'circle-x');
    }

    private function ensureOpen(Occasion $occasion): void
    {
        if (! $occasion->isOpen()) {
            throw BusinessException::because('occasions::errors.closed', 409);
        }
    }

    private function tellGuests(Occasion $occasion, string $key, string $icon): void
    {
        $people = $occasion->guests()->whereIn('status', [RequestStatus::Accepted, RequestStatus::Pending])->with('pet.owner')->get()
            ->map(fn (Guest $guest): User => $guest->pet->owner)->unique('id')->where('id', '!=', $occasion->host->owner_id);
        $this->notify->handle($people, "occasions::notifications.{$key}", ['title' => $occasion->title], "/app/occasions/{$occasion->id}", $icon);
    }
}
