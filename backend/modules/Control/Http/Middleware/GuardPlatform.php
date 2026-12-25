<?php

declare(strict_types=1);

namespace Modules\Control\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Control\Application\AppVersions;
use Modules\Control\Domain\AppState;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;
use Symfony\Component\HttpFoundation\Response;

/** Turns away stopped versions of the app, and everyone but the team while the platform is closed. */
final class GuardPlatform
{
    /** Always open: what tells a client why it was turned away, and the way in for the team. */
    private const array OPEN = ['api/v1/public/setup', 'api/v1/auth/*', 'api/v1/admin/*', 'api/v1/me'];

    public function __construct(private readonly AppVersions $versions, private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/v1/public/setup')) {
            return $next($request);
        }

        if (($app = AppVersions::read($request->header('X-App'))) !== null) {
            $version = $this->versions->state($app);

            if ($version['state'] === AppState::Stopped) {
                throw BusinessException::because('control::errors.update_required', 426, meta: ['link' => $version['link']]);
            }
        }

        if ($this->settings->get('service.closed') && ! $request->is(self::OPEN) && ! $request->user('sanctum')?->can('admin.view')) {
            throw BusinessException::because('control::errors.closed', 503);
        }

        return $next($request);
    }
}
