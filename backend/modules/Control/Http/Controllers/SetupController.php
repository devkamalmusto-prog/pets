<?php

declare(strict_types=1);

namespace Modules\Control\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Control\Application\AppVersions;
use Modules\Control\Application\Setup;
use Modules\Shared\Http\ApiResponse;

/** The first thing every client asks. An unchanged answer costs one empty reply. */
final class SetupController
{
    public function __invoke(Request $request, Setup $setup, AppVersions $versions): JsonResponse
    {
        $app = AppVersions::read($request->header('X-App'));
        $data = $setup->in(app()->getLocale());

        $response = ApiResponse::ok([
            ...$data,
            'settings' => (object) $data['settings'],
            'words' => (object) $data['words'],
            'downloads' => (object) $data['downloads'],
            'app' => $app === null ? null : $versions->state($app),
        ])->setEtag(sha1(implode('|', [$data['version'], app()->getLocale(), $app['platform'] ?? '', $app['version'] ?? ''])));
        $response->isNotModified($request);

        return $response;
    }
}
