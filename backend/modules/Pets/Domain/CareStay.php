<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shared\Domain\Model;

/**
 * @property string $pet_id
 * @property string $token
 * @property string $caretaker_name
 * @property string|null $caretaker_phone
 * @property string|null $notes
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property CarbonImmutable|null $closed_at
 * @property-read Pet $pet
 */
final class CareStay extends Model
{
    protected $table = 'pet_care_stays';

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'closed_at' => 'immutable_datetime'];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null && $this->starts_on->isPast() && $this->ends_on->endOfDay()->isFuture();
    }

    /** @param Builder<CareStay> $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('closed_at')->where('starts_on', '<=', today())->where('ends_on', '>=', today());
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
