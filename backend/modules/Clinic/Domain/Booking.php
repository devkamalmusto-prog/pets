<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Directory\Domain\VetProfile;
use Modules\Health\Domain\RecordKind;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A time at a desk. The client may be on the platform, or only a name and a phone number the desk wrote down.
 *
 * @property string $practice_id
 * @property string|null $offer_id
 * @property string|null $vet_profile_id the doctor who will see the animal
 * @property string|null $pet_id
 * @property string|null $client_id
 * @property string|null $guest_name
 * @property string|null $guest_phone
 * @property string|null $guest_pet
 * @property RecordKind $kind
 * @property string $title
 * @property int|null $price_syp
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property BookingStatus $status
 * @property bool $by_desk
 * @property bool $shares_file the owner lets the doctor open the medical file on that day
 * @property string|null $notes
 * @property string|null $reply
 * @property-read Practice $practice
 * @property-read VetProfile|null $doctor
 * @property-read Pet|null $pet
 * @property-read User|null $client
 * @property-read Bill|null $bill
 */
final class Booking extends Model
{
    use Audited;

    protected $table = 'practice_bookings';

    protected function casts(): array
    {
        return [
            'kind' => RecordKind::class,
            'price_syp' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
            'by_desk' => 'boolean',
            'shares_file' => 'boolean',
        ];
    }

    public function petName(): string
    {
        return $this->pet->name ?? (string) $this->guest_pet;
    }

    /** The file opens for the doctor on the day of the visit only, when the owner agreed to it. */
    public function opensFile(): bool
    {
        return $this->shares_file && $this->pet_id !== null && $this->starts_at->isToday()
            && in_array($this->status, [BookingStatus::Confirmed, BookingStatus::Arrived], true);
    }

    /** @param Builder<Booking> $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::OPEN);
    }

    /** @return BelongsTo<Practice, $this> */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(Practice::class);
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<User, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<Bill, $this> */
    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class);
    }
}
