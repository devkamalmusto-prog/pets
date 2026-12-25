<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use Carbon\CarbonImmutable;
use Modules\Shared\Domain\Model;

/**
 * @property string $user_id
 * @property CodePurpose $purpose
 * @property string $sent_to
 * @property string $code_hash
 * @property int $attempts
 * @property CarbonImmutable $expires_at
 */
final class VerificationCode extends Model
{
    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['purpose' => CodePurpose::class, 'expires_at' => 'immutable_datetime'];
    }
}
