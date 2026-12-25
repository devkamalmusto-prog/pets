<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Shared\Application\SlugGenerator;

final class RegisterUser
{
    public function __construct(private readonly SlugGenerator $slugs, private readonly SendCode $sendCode) {}

    public function handle(string $name, Login $login, string $password): User
    {
        $user = DB::transaction(fn (): User => User::query()->create([
            'role_id' => Role::idOf(Role::OWNER),
            'name' => $name,
            'slug' => $this->slugs->for(User::class, $name),
            $login->column => $login->value,
            'password' => $password,
            'locale' => app()->getLocale(),
        ])->refresh());

        $this->sendCode->handle($user, VerificationCode::VERIFY);

        return $user;
    }
}
