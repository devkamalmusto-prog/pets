<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;
use Symfony\Component\HttpFoundation\Response;

/** Actions that reach other people need a confirmed email or phone. */
final class EnsureAccountVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->verified_at === null) {
            throw BusinessException::because('identity::errors.not_verified', 403);
        }

        return $next($request);
    }
}
