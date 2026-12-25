<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;

final class SignIn
{
    /** Compared against when the account does not exist, so both answers take the same time. */
    private const string DUMMY_HASH = '$2y$12$KIXQh3m0c1yYQ5v2g1sZ7e3Y6yFJr0m9G8wW3h2sQ0rjv8K2l0F5W';

    public function __construct(private readonly Settings $settings) {}

    public function handle(Login $login, string $password): User
    {
        $key = 'login:'.sha1($login->value);

        if (RateLimiter::tooManyAttempts($key, $this->settings->int('accounts.sign_in_tries'))) {
            throw BusinessException::because('identity::errors.locked', 429, 'login', ['retry_after' => RateLimiter::availableIn($key)]);
        }

        $user = User::query()->where($login->column, $login->value)->first();

        if (! password_verify($password, $user->password ?? self::DUMMY_HASH) || $user === null) {
            RateLimiter::hit($key, $this->settings->int('accounts.lock_minutes') * 60);
            throw BusinessException::because('identity::errors.wrong_login', field: 'password');
        }
        if (! $user->isActive()) {
            throw BusinessException::because('identity::errors.suspended', 403);
        }

        RateLimiter::clear($key);
        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => $password]);
        }

        return $user;
    }
}
