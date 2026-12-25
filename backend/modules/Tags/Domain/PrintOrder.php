<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Modules\Billing\Domain\Contracts\Payable;
use Modules\Billing\Domain\Payment;
use Modules\Geo\Domain\HasAddress;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * A printed code on its way to a pet. The look is copied, so later edits never change what was ordered.
 *
 * @property string $user_id
 * @property string $pet_id
 * @property string $product_id
 * @property array<string, string|null> $look
 * @property int $quantity
 * @property string $receiver
 * @property string $phone
 * @property string|null $notes
 * @property OrderStatus $status
 * @property string|null $tracking
 * @property-read Pet $pet
 * @property-read PrintProduct $product
 * @property-read User $user
 * @property-read Payment|null $payment
 */
final class PrintOrder extends Model implements Payable
{
    use Audited, HasAddress;

    protected function casts(): array
    {
        return ['look' => 'array', 'status' => OrderStatus::class];
    }

    public function paid(): void
    {
        $this->update(['status' => OrderStatus::Paid]);
    }

    public function refused(): void
    {
        $this->update(['status' => OrderStatus::Cancelled]);
    }

    public function link(): string
    {
        return '/app/orders';
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    /** @return BelongsTo<PrintProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(PrintProduct::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return MorphOne<Payment, $this> */
    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }
}
