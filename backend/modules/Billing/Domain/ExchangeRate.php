<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * Syrian pounds for one dollar. Rates are only added, so every payment can be traced to the rate of its day.
 *
 * @property float $rate
 * @property int $round_to
 * @property string $created_by
 * @property-read User|null $author
 */
final class ExchangeRate extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['rate' => 'float'];
    }

    public function inPounds(float $usd): float
    {
        return ceil(round($usd * $this->rate / $this->round_to, 4)) * $this->round_to;
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
