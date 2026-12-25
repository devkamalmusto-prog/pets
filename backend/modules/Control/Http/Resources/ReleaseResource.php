<?php

declare(strict_types=1);

namespace Modules\Control\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Control\Domain\AppRelease;

/** @property AppRelease $resource */
final class ReleaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only(['id', 'platform', 'version', 'link', 'is_required', 'is_stopped', 'created_at', 'deleted_at']),
            // The form edits every language at once.
            'notes' => $this->resource->notes?->values,
        ];
    }
}
