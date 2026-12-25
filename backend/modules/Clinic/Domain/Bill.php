<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * What a visit cost and what was paid of it. Amounts are whole Syrian pounds.
 *
 * @property string $practice_id
 * @property int $number counts up inside each desk
 * @property string|null $booking_id
 * @property string|null $pet_id
 * @property string|null $client_id
 * @property string $client_name
 * @property list<array{title: string, quantity: int, price: int}> $lines
 * @property int $discount
 * @property int $total
 * @property int $paid
 * @property CarbonImmutable $issued_on
 * @property CarbonImmutable|null $voided_at
 * @property string|null $notes
 * @property-read Practice $practice
 * @property-read Pet|null $pet
 */
final class Bill extends Model
{
    use Audited;

    protected $table = 'practice_bills';

    protected function casts(): array
    {
        return [
            'number' => 'integer', 'lines' => 'array', 'discount' => 'integer', 'total' => 'integer', 'paid' => 'integer',
            'issued_on' => 'immutable_date', 'voided_at' => 'immutable_datetime',
        ];
    }

    /** One word for where it stands: void, paid, part or due. */
    public function state(): string
    {
        return match (true) {
            $this->voided_at !== null => 'void',
            $this->paid >= $this->total => 'paid',
            $this->paid > 0 => 'part',
            default => 'due',
        };
    }

    /** @return BelongsTo<Practice, $this> */
    public function practice(): BelongsTo
    {
        return $this->belongsTo(Practice::class);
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

    /** @return HasMany<Receipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->orderBy('id');
    }
}
