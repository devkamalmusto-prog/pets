<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Messaging\Domain\Broadcast;

/** @property Broadcast $resource */
final class BroadcastResource extends JsonResource
{
    public const array RELATIONS = ['author', 'role', 'governorate'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $broadcast = $this->resource;

        return [
            'id' => $broadcast->id,
            'text' => $broadcast->text->values,
            'link' => $broadcast->link,
            'push' => $broadcast->push,
            'mail' => $broadcast->mail,
            'role' => $broadcast->role?->name,
            'governorate' => $broadcast->governorate?->name,
            'author' => $broadcast->author->name,
            'people_count' => $broadcast->people_count,
            'pushed_count' => $broadcast->pushed_count,
            'finished' => $broadcast->finished,
            'created_at' => $broadcast->created_at,
        ];
    }
}
