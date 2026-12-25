<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Mail;
use Modules\Identity\Domain\CodePurpose;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Mail\NoticeMail;
use Modules\Shared\Domain\BusinessException;

/** Moves an account to a new email or phone number once the new one has answered with its code. */
final class ChangeContact
{
    public function __construct(private readonly SendCode $sendCode, private readonly CheckCode $checkCode) {}

    public function ask(User $user, Login $new): void
    {
        $this->sendCode->handle($user, CodePurpose::Contact, $new);
    }

    public function confirm(User $user, string $code): void
    {
        $new = $this->checkCode->handle($user, CodePurpose::Contact, $code);
        if (User::query()->where($new->column, $new->value)->whereKeyNot($user->id)->exists()) {
            throw BusinessException::because('identity::errors.login_taken', field: 'code');
        }

        $this->warn($user);
        $user->update([$new->column => $new->value, 'verified_at' => $user->verified_at ?? now()]);
    }

    /** One of the two stays, so the person can always sign in. */
    public function remove(User $user, string $column): void
    {
        if ($user->email === null || $user->phone === null) {
            throw BusinessException::because('identity::errors.last_contact', 409);
        }

        $this->warn($user);
        $user->update([$column => null]);
    }

    /** The old email hears about it, in case someone else is behind the change. */
    private function warn(User $user): void
    {
        if ($user->email !== null) {
            Mail::to($user->email)->locale($user->locale)->queue(new NoticeMail(
                __('identity::messages.contact_subject', locale: $user->locale),
                __('identity::messages.contact_changed', locale: $user->locale),
            ));
        }
    }
}
