<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Health\Domain\RecordKind;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * One thing a desk does, how long it takes and what it costs.
 *
 * @property string $practice_id
 * @property RecordKind $kind
 * @property string $name
 * @property int $minutes
 * @property int|null $price_syp empty when the price depends on the case
 * @property bool $is_active
 * @property-read Practice $practice
 */
final class Offer extends Model
{
    use Audited;

    protected $table = 'practice_offers';

    protected function casts(): array
    {
        return ['kind' => RecordKind::class, 'minutes' => 'integer', 'price_syp' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Practice, $this> */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(Practice::class);
    }
}
