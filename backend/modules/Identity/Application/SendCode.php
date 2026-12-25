<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Identity\Domain\CodePurpose;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Identity\Infrastructure\Mail\CodeMail;
use Modules\Shared\Application\Settings\Settings;

/** One live code per person and purpose, sent to one email or phone. Only its hash is stored. */
final class SendCode
{
    public function __construct(private readonly SmsGateway $sms, private readonly Settings $settings) {}

    public function handle(User $user, CodePurpose $purpose, Login $to): void
    {
        $trial = $to->isEmail() ? null : $this->sms->trialCode();
        if ($trial !== null && $purpose === CodePurpose::Reset && $user->holds(Permission::ViewAdmin->value)) {
            // Everyone knows the trial code, so it must never open the admin area.
            return;
        }

        $minutes = $this->settings->int('accounts.code_minutes');
        $code = $trial ?? (string) random_int(100000, 999999);
        VerificationCode::query()->where('user_id', $user->id)->where('purpose', $purpose)->forceDelete();
        VerificationCode::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'sent_to' => $to->value,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes($minutes),
        ]);

        match (true) {
            $to->isEmail() => Mail::to($to->value)->locale(app()->getLocale())->queue(new CodeMail($purpose, $code, $minutes)),
            $trial === null => SendText::dispatch($to->value, __("identity::messages.code_{$purpose->value}", ['code' => $code, 'minutes' => $minutes])),
            default => null,
        };
    }

    /**
     * What the screen may tell about the message, the same whether the account exists or not.
     *
     * @return array{channel: string, trial_code: string|null}
     */
    public function receipt(Login $to): array
    {
        return ['channel' => $to->isEmail() ? 'email' : 'sms', 'trial_code' => $to->isEmail() ? null : $this->sms->trialCode()];
    }
}
