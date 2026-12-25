<?php

declare(strict_types=1);

namespace Modules\Community\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Community\Domain\Report;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Shared\Domain\Contracts\Reportable;

/** @property Report $resource */
final class ReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'type' => $this->resource->subject_type,
            'reason' => $this->resource->reason,
            'note' => $this->resource->note,
            'status' => $this->resource->status,
            'text' => $this->resource->subject instanceof Reportable ? $this->resource->subject->reportedText() : null,
            'reporter' => new PersonResource($this->resource->reporter),
            'created_at' => $this->resource->created_at,
        ];
    }
}
