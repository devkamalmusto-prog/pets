<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Directory\Domain\VetProfile;
use Modules\Shared\Domain\Model;

/**
 * A doctor this pet has seen, whether or not they are on the platform.
 *
 * @property string $pet_id
 * @property string $name
 * @property string|null $clinic_name
 * @property string|null $phone
 * @property string|null $vet_profile_id
 * @property bool $is_primary
 * @property int $visits_count
 * @property CarbonImmutable|null $last_visit_on
 * @property string|null $notes
 * @property-read VetProfile|null $vet
 */
final class PetDoctor extends Model
{
    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'last_visit_on' => 'immutable_date'];
    }

    /** @return BelongsTo<VetProfile, $this> */
    public function vet(): BelongsTo
    {
        return $this->belongsTo(VetProfile::class, 'vet_profile_id');
    }
}
