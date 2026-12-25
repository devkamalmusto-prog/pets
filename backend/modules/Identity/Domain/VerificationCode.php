<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use Carbon\CarbonImmutable;
use Modules\Shared\Domain\Model;

/**
 * @property string $user_id
 * @property string $purpose
 * @property string $code_hash
 * @property int $attempts
 * @property CarbonImmutable $expires_at
 */
final class VerificationCode extends Model
{
    public const string VERIFY = 'verify';

    public const string RESET = 'reset';

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }
}
