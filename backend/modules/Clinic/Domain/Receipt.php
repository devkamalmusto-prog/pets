<?php

declare(strict_types=1);

namespace Modules\Clinic\Domain;

use Carbon\CarbonImmutable;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * Money the desk took for a bill.
 *
 * @property string $bill_id
 * @property int $amount
 * @property string $method
 * @property CarbonImmutable $received_on
 */
final class Receipt extends Model
{
    use Audited;

    public const array METHODS = ['cash', 'transfer', 'card'];

    protected $table = 'practice_receipts';

    protected function casts(): array
    {
        return ['amount' => 'integer', 'received_on' => 'immutable_date'];
    }
}
