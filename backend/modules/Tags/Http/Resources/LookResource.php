<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Media\Http\MediaResource;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\PrintOrder;
use Modules\Tags\Domain\QrDesign;

/**
 * Every choice of a look, the untouched ones too, so whoever draws it never guesses.
 *
 * @property QrDesign|PrintOrder|null $resource
 */
final class LookResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...Look::DEFAULT,
            ...$this->resource->look ?? [],
            'picture' => MediaResource::of($this->resource?->picture),
            'backdrop' => MediaResource::of($this->resource?->backdrop),
        ];
    }
}
