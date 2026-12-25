<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Directory\Domain\VetProfile;
use Modules\Media\Domain\HasAttachments;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $author_id
 * @property string|null $doctor_id
 * @property string|null $vet_profile_id
 * @property string|null $protocol_id
 * @property string|null $amends_id
 * @property RecordKind $kind
 * @property string $title
 * @property string|null $visit_reason
 * @property string|null $symptoms
 * @property string|null $diagnosis
 * @property string|null $notes
 * @property string|null $advice what to do at home
 * @property string|null $rx_code opens the prescription for a pharmacy
 * @property list<array{name: string, dose?: string|null, times_per_day?: int|null, days?: int|null, how?: string|null}>|null $prescriptions
 * @property string|null $weight_kg
 * @property string|null $temperature
 * @property CarbonImmutable $recorded_on
 * @property CarbonImmutable|null $next_due_on
 * @property CarbonImmutable|null $sealed_at
 * @property-read Pet $pet
 * @property-read PetDoctor|null $doctor
 * @property-read Protocol|null $protocol
 */
final class MedicalRecord extends Model
{
    use Audited, HasAttachments;

    protected function casts(): array
    {
        return [
            'kind' => RecordKind::class,
            'prescriptions' => 'array',
            'recorded_on' => 'immutable_date',
            'next_due_on' => 'immutable_date',
            'sealed_at' => 'immutable_datetime',
        ];
    }

    /** The seal holds in the model itself, so no code path can get around it. */
    protected static function booted(): void
    {
        $guard = static function (MedicalRecord $record): void {
            if ($record->exists && $record->getOriginal('sealed_at') !== null) {
                throw BusinessException::because('health::errors.sealed', 409);
            }
        };
        self::updating($guard);
        self::deleting($guard);
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function vet(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }

    public function isSealed(): bool
    {
        return $this->sealed_at !== null;
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<PetDoctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(PetDoctor::class);
    }

    /** @return BelongsTo<Protocol, $this> */
    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }
}
