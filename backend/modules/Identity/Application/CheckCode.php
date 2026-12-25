<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Hash;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Shared\Domain\BusinessException;

final class CheckCode
{
    private const int ATTEMPTS = 5;

    /** Uses the code up, or throws. */
    public function handle(?User $user, string $purpose, string $code): void
    {
        $stored = $user === null ? null : VerificationCode::query()
            ->where('user_id', $user->id)->where('purpose', $purpose)
            ->where('expires_at', '>', now())->where('attempts', '<', self::ATTEMPTS)
            ->first();

        if ($stored === null || ! Hash::check($code, $stored->code_hash)) {
            $stored?->increment('attempts');
            throw BusinessException::because('identity::errors.wrong_code', field: 'code');
        }

        $stored->forceDelete();
    }
}
