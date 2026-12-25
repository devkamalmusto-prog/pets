<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Chat\Domain\Sticker;
use Modules\Media\Http\MediaResource;

/** @property Sticker $resource */
final class StickerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource->id, 'name' => (string) $this->resource->name, 'picture' => MediaResource::of($this->resource->picture)];
    }
}
