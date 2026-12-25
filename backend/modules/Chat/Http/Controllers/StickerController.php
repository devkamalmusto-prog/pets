<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Chat\Domain\Sticker;
use Modules\Chat\Domain\StickerPack;
use Modules\Chat\Http\Resources\StickerResource;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Http\ApiResponse;

final class StickerController
{
    public function __invoke(PlatformCache $cache): JsonResponse
    {
        return ApiResponse::ok($cache->remember(CacheArea::Options, 'stickers:'.app()->getLocale(), static fn (): array => StickerPack::query()
            ->with(['stickers' => fn ($stickers) => $stickers->orderBy('sort_order')->orderBy('id'), 'stickers.picture'])->orderBy('sort_order')->orderBy('id')->get()
            ->map(static fn (StickerPack $pack): array => [
                'id' => $pack->id,
                'name' => (string) $pack->name,
                'icon' => $pack->icon,
                'stickers' => $pack->stickers->map(static fn (Sticker $sticker): array => (array) json_decode((string) json_encode(new StickerResource($sticker)), true))->all(),
            ])->all()));
    }
}
