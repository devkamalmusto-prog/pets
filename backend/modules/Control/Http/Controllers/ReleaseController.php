<?php

declare(strict_types=1);

namespace Modules\Control\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Control\Domain\AppRelease;
use Modules\Control\Http\Requests\SaveReleaseRequest;
use Modules\Control\Http\Resources\ReleaseResource;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** Versions of the phone app. Stopping one, or requiring a newer one, reaches phones with their next request. */
final class ReleaseController
{
    public function __construct(private readonly PlatformCache $cache, private readonly TrashBin $trash) {}

    public function index(ListRequest $request): JsonResponse
    {
        $page = AppRelease::query()
            ->when($request->trashed(), fn ($q) => $q->onlyTrashed())
            ->when($request->input('status'), fn ($q, string $platform) => $q->where('platform', $platform))
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, ReleaseResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return ApiResponse::ok(new ReleaseResource(AppRelease::query()->findOrFail($id)));
    }

    public function store(SaveReleaseRequest $request): JsonResponse
    {
        return $this->saved(AppRelease::query()->create($request->fields())->refresh(), 'control::messages.release_added', 201);
    }

    public function update(SaveReleaseRequest $request, string $id): JsonResponse
    {
        $release = AppRelease::query()->findOrFail($id);
        $release->update($request->fields());

        return $this->saved($release, 'shared::messages.updated');
    }

    public function destroy(string $id): JsonResponse
    {
        $release = AppRelease::query()->findOrFail($id);
        $release->delete();

        return $this->saved($release, 'shared::messages.deleted');
    }

    public function restore(string $id): JsonResponse
    {
        return $this->saved($this->trash->restore(AppRelease::query(), $id), 'shared::messages.restored');
    }

    public function purge(string $id): JsonResponse
    {
        $this->trash->purge(AppRelease::query(), $id);

        return ApiResponse::ok(message: __('shared::messages.purged'));
    }

    private function saved(mixed $release, string $message, int $status = 200): JsonResponse
    {
        $this->cache->clear(CacheArea::Pages);

        return ApiResponse::ok(new ReleaseResource($release), __($message), status: $status);
    }
}
