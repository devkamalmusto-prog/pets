<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Domain\User;
use Modules\Media\Http\MediaResource;

/**
 * What anyone may know about a person.
 *
 * @property User $resource
 */
final class PersonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'avatar' => MediaResource::of($this->resource->avatar),
        ];
    }
}
