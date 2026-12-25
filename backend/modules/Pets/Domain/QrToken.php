<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shared\Domain\Model;

/**
 * The code on the tag. The address it opens never changes; what it shows does.
 *
 * @property string $pet_id
 * @property string $code
 * @property string|null $nfc_uid
 * @property array<string, bool> $privacy
 * @property string|null $vet_pin_hash
 * @property CarbonImmutable|null $vet_pin_expires_at
 * @property int $vet_pin_attempts
 * @property-read Pet $pet
 */
final class QrToken extends Model
{
    /** What the card shows until the owner decides otherwise. */
    public const array PRIVACY = [
        'show_owner' => true,
        'show_area' => true,
        'show_health' => true,
        'show_family' => true,
        'show_phone' => false,
        'lost_show_phone' => true,
        'lost_show_health' => true,
    ];

    protected $hidden = ['vet_pin_hash'];

    protected function casts(): array
    {
        return ['privacy' => 'array', 'vet_pin_expires_at' => 'immutable_datetime'];
    }

    public function allows(string $setting): bool
    {
        return $this->privacy[$setting] ?? self::PRIVACY[$setting];
    }

    public function url(): string
    {
        return config('pety.web_url')."/q/{$this->code}";
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }
}
