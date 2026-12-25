<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Application\References\RoleList;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Identity\Infrastructure\Console\MakeAdmin;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['user' => User::class, 'role' => Role::class, 'verification_code' => VerificationCode::class]);
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        foreach (Permission::values() as $permission) {
            Gate::define($permission, static fn (User $user): bool => $user->holds($permission));
        }

        Sanctum::authenticateAccessTokensUsing(
            static fn (PersonalAccessToken $token, bool $valid): bool => $valid && $token->tokenable instanceof User && $token->tokenable->isActive(),
        );

        $this->app->make(ReferenceRegistry::class)->add(new RoleList);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('accounts', 'key-round', fn (): array => [
            Field::number('session_days', 1, 365)->required()->default(30),
            Field::number('sign_in_tries', 3, 20)->required()->default(5),
            Field::number('lock_minutes', 1, 1440)->required()->default(5),
            Field::number('code_minutes', 2, 120)->required()->default(15),
            Field::number('code_tries', 3, 20)->required()->default(5),
        ]));
        $this->commands([MakeAdmin::class]);
    }
}
