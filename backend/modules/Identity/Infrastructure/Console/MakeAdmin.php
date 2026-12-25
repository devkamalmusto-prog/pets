<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

/** The first admin is made on the server. There is no default admin account or password. */
final class MakeAdmin extends Command
{
    protected $signature = 'pety:admin {login : email or phone of a registered account}';

    protected $description = 'Give a registered account the administrator role';

    public function handle(): int
    {
        $login = Login::parse((string) $this->argument('login'));
        $user = User::query()->where($login->column, $login->value)->first();

        if ($user === null) {
            $this->error('No account uses this email or phone. Register it first.');

            return self::FAILURE;
        }

        $user->update(['role_id' => Role::idOf(Role::ADMIN), 'verified_at' => $user->verified_at ?? now()]);
        $this->info("{$user->name} is now an administrator.");

        return self::SUCCESS;
    }
}
