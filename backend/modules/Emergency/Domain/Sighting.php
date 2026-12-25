<?php

declare(strict_types=1);

namespace Modules\Emergency\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\HasAttachments;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/**
 * @property string $alert_id
 * @property string|null $phone
 * @property string|null $note
 * @property string $source
 * @property GeoPoint $location
 * @property CarbonImmutable $seen_at
 */
final class Sighting extends Model
{
    use HasAttachments;

    protected $table = 'lost_pet_sightings';

    protected function casts(): array
    {
        return ['location' => GeoPoint::class, 'seen_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<LostAlert, $this> */
    public function alert(): BelongsTo
    {
        return $this->belongsTo(LostAlert::class);
    }
}
