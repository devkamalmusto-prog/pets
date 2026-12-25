<?php

declare(strict_types=1);

namespace Modules\Media\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Domain\Media;
use Modules\Shared\Application\Settings\Settings;

/**
 * Addresses are built here from relative paths, so the storage can change without touching the data.
 *
 * @property Media $resource
 */
final class MediaResource extends JsonResource
{
    public static function of(?Media $media): ?self
    {
        return $media === null ? null : new self($media);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $media = $this->resource;

        return [
            'id' => $media->id,
            'url' => self::url($media, $media->path),
            'thumb_url' => $media->thumb_path ? self::url($media, $media->thumb_path) : null,
            'mime' => $media->mime,
            'width' => $media->width,
            'height' => $media->height,
            'name' => $media->original_name,
        ];
    }

    private static function url(Media $media, string $path): string
    {
        $disk = Storage::disk($media->disk);

        return $media->collection->isPrivate()
            ? $disk->temporaryUrl($path, now()->addMinutes(app(Settings::class)->int('files.link_minutes')))
            : $disk->url($path);
    }
}
