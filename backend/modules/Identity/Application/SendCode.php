<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Identity\Infrastructure\Mail\CodeMail;

/** One live code per person and purpose. Only its hash is stored. */
final class SendCode
{
    private const int MINUTES = 15;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(User $user, string $purpose): void
    {
        $code = (string) random_int(100000, 999999);

        VerificationCode::query()->where('user_id', $user->id)->where('purpose', $purpose)->forceDelete();
        VerificationCode::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTES),
        ]);

        $text = __("identity::messages.code_{$purpose}", ['code' => $code, 'minutes' => self::MINUTES]);

        $user->email !== null
            ? Mail::to($user->email)->locale(app()->getLocale())->queue(new CodeMail($text))
            : $this->sms->send((string) $user->phone, $text);
    }
}
