<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Billing\Domain\Contracts\Payable;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * One row of the operations table. Amounts and rate are frozen on the day the buyer paid.
 *
 * @property int $number
 * @property string $user_id
 * @property string $payable_type
 * @property TranslatedText $title
 * @property float $list_usd
 * @property float $amount_usd
 * @property float|null $rate
 * @property float|null $amount_syp
 * @property string $method_id
 * @property string|null $reference
 * @property string|null $receipt_id
 * @property PaymentStatus $status
 * @property string|null $note
 * @property string|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property-read User $user
 * @property-read PaymentMethod $method
 * @property-read Media|null $receipt
 * @property-read (Payable&Model)|null $payable
 */
final class Payment extends Model
{
    use Audited;

    protected function casts(): array
    {
        return [
            'title' => TranslatedText::class,
            'list_usd' => 'float',
            'amount_usd' => 'float',
            'rate' => 'float',
            'amount_syp' => 'float',
            'status' => PaymentStatus::class,
            'decided_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class)->withTrashed();
    }

    /** @return BelongsTo<Media, $this> */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }
}
