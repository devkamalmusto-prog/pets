<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * The desk of a vet or of a place: when it works, what it offers and how it takes bookings.
 *
 * @property string|null $vet_profile_id
 * @property string|null $organization_id
 * @property bool $is_open takes bookings from the public page
 * @property bool $confirms_itself a free time is confirmed at once, without waiting for the desk
 * @property array<string, array{open: string, close: string}|null>|null $hours
 * @property list<string>|null $days_off
 * @property int $slot_minutes
 * @property int $capacity visits that can run at the same moment
 * @property int $days_ahead
 * @property int $notice_hours
 * @property string|null $note
 * @property-read VetProfile|null $vet
 * @property-read Organization|null $organization
 */
final class Practice extends Model
{
    use Audited;

    public const array RELATIONS = [
        'vet.user.avatar', 'vet.governorate', 'vet.city', 'organization.logo', 'organization.mainBranch.governorate', 'organization.mainBranch.city',
    ];

    private const array DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'confirms_itself' => 'boolean',
            'hours' => 'array',
            'days_off' => 'array',
            'slot_minutes' => 'integer',
            'capacity' => 'integer',
            'days_ahead' => 'integer',
            'notice_hours' => 'integer',
        ];
    }

    /** The directory and the search say who takes bookings, so they always hear about it from here. */
    protected static function booted(): void
    {
        self::saved(function (self $practice): void {
            if ($practice->wasRecentlyCreated || $practice->wasChanged('is_open')) {
                ($practice->organization ?? $practice->vet)?->update(['takes_bookings' => (bool) $practice->is_open]);
            }
        });
    }

    public function name(): string
    {
        return $this->organization->name ?? (string) $this->vet?->user->name;
    }

    public function link(): string
    {
        return $this->organization ? "/directory/{$this->organization->slug}" : "/vets/{$this->vet?->slug}";
    }

    /** @return array<string, array{open: string, close: string}|null> its own hours, or the ones the main branch shows */
    public function week(): array
    {
        return $this->hours ?? $this->organization?->mainBranch->working_hours ?? [];
    }

    /** @return array{CarbonImmutable, CarbonImmutable}|null when the desk opens and closes that day */
    public function openOn(CarbonImmutable $day): ?array
    {
        $hours = $this->week()[self::DAYS[$day->dayOfWeek]] ?? null;
        if ($hours === null || in_array($day->toDateString(), $this->days_off ?? [], true)) {
            return null;
        }
        $opens = $day->setTimeFromTimeString($hours['open']);
        $closes = $day->setTimeFromTimeString($hours['close']);

        return [$opens, $closes->gt($opens) ? $closes : $day->endOfDay()];
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function vet(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }
}
