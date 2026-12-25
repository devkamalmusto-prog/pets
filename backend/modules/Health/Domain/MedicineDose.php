<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Carbon\CarbonImmutable;
use Modules\Shared\Domain\Model;

/**
 * One dose that was given.
 *
 * @property string $medicine_id
 * @property CarbonImmutable $given_on
 * @property string $given_by
 */
final class MedicineDose extends Model
{
    protected function casts(): array
    {
        return ['given_on' => 'immutable_date'];
    }
}
