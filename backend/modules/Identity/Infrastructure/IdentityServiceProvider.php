<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Identity\Application\References\RoleList;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\VerificationCode;
use Modules\Identity\Infrastructure\Console\MakeAdmin;
use Modules\Identity\Infrastructure\Sms\LogSmsGateway;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, LogSmsGateway::class);
    }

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
        $this->commands([MakeAdmin::class]);
    }
}
