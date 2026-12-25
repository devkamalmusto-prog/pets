<?php

declare(strict_types=1);

namespace Modules\Control\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Control\Http\Requests\ClearCacheRequest;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Http\ApiResponse;

/** What is kept, for how long, and when it was last cleared. The times themselves are saved like any other setting. */
final class CacheController
{
    public function __construct(private readonly PlatformCache $cache) {}

    public function index(): JsonResponse
    {
        return ApiResponse::ok(array_map(function (CacheArea $area): array {
            $state = $this->cache->state($area);

            return [
                'key' => $area->value,
                'icon' => $area->icon(),
                'on' => $state['on'],
                'seconds' => $state['seconds'],
                'cleared_at' => $state['stamp'] === '0' ? null : now()->setTimestamp(intdiv((int) $state['stamp'], 1000))->toIso8601String(),
            ];
        }, CacheArea::cases()));
    }

    public function clear(ClearCacheRequest $request): JsonResponse
    {
        $this->cache->clear(...$request->areas());

        return ApiResponse::ok(message: __('control::messages.cache_cleared'));
    }
}
