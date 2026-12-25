<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Directory\Domain\VetProfile;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A booked visit. It closes when it is done, and points to the record written that day.
 *
 * @property string $pet_id
 * @property string|null $vet_profile_id the vet who booked it; empty when the owner did
 * @property string|null $doctor_id
 * @property string|null $record_id
 * @property RecordKind $kind
 * @property string $title
 * @property CarbonImmutable $starts_at
 * @property string|null $notes
 * @property AppointmentStatus $status
 * @property CarbonImmutable|null $reminded_at
 * @property string|null $place where it happens, when it was booked at a clinic
 * @property string|null $booking_id the booking behind it, which is then the one that changes
 * @property-read Pet $pet
 * @property-read VetProfile|null $vet
 * @property-read PetDoctor|null $doctor
 */
final class Appointment extends Model implements WrittenByVet
{
    use Audited;

    protected function casts(): array
    {
        return [
            'kind' => RecordKind::class,
            'status' => AppointmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    public function vetProfileId(): ?string
    {
        return $this->vet_profile_id;
    }

    /**
     * Visits still ahead, and past ones that nobody closed yet.
     *
     * @param  Builder<Appointment>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', AppointmentStatus::Scheduled);
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function vet(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }

    /** @return BelongsTo<PetDoctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(PetDoctor::class);
    }
}
