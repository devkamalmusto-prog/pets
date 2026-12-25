<?php

declare(strict_types=1);

namespace Modules\Hosting\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Geo\Domain\City;
use Modules\Geo\Domain\Governorate;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\CareStay;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Model;

/**
 * A pet that stays with someone for some days: asked for, agreed on in messages, handed over and given back.
 *
 * @property string $pet_id
 * @property string $owner_id
 * @property string|null $host_id
 * @property string|null $call_id the open call this offer answers
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string|null $message
 * @property int|null $price_per_day
 * @property StayStatus $status
 * @property string|null $governorate_id
 * @property string|null $city_id
 * @property string|null $care_stay_id
 * @property string|null $conversation_id
 * @property int|null $offers_count
 * @property-read Pet $pet
 * @property-read User $owner
 * @property-read User|null $host
 * @property-read CareStay|null $careStay
 * @property-read Governorate|null $governorate
 * @property-read City|null $city
 */
final class HostStay extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'status' => StayStatus::class];
    }

    public function days(): int
    {
        return (int) $this->starts_on->diffInDays($this->ends_on) + 1;
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<self, $this> what people answered to a call */
    public function offers(): HasMany
    {
        return $this->hasMany(self::class, 'call_id');
    }

    /** @return BelongsTo<CareStay, $this> */
    public function careStay(): BelongsTo
    {
        return $this->belongsTo(CareStay::class);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
