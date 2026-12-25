<?php

declare(strict_types=1);

namespace Modules\Community\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Community\Domain\Comment;
use Modules\Identity\Http\Resources\PersonResource;

/** @property Comment $resource */
final class CommentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'body' => $this->resource->body,
            'person' => new PersonResource($this->resource->user),
            'mine' => $this->resource->user_id === $request->user('sanctum')?->getKey(),
            'replies' => self::collection($this->whenLoaded('replies')),
            'created_at' => $this->resource->created_at,
        ];
    }
}
