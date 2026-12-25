<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Hash;
use Modules\Identity\Domain\CodePurpose;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;

final class CheckCode
{
    public function __construct(private readonly Settings $settings) {}

    /** Uses the code up and tells where it had been sent, or throws. */
    public function handle(?User $user, CodePurpose $purpose, string $code): Login
    {
        $stored = $user === null ? null : VerificationCode::query()
            ->where('user_id', $user->id)->where('purpose', $purpose)
            ->where('expires_at', '>', now())->where('attempts', '<', $this->settings->int('accounts.code_tries'))
            ->first();

        if ($stored === null || ! Hash::check($code, $stored->code_hash)) {
            $stored?->increment('attempts');
            throw BusinessException::because('identity::errors.wrong_code', field: 'code');
        }

        $stored->forceDelete();

        return Login::parse($stored->sent_to);
    }
}
