<?php

declare(strict_types=1);

namespace Modules\Ratings\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Ratings\Domain\Rating;

/** @property Rating $resource */
final class RatingResource extends JsonResource
{
    public const array RELATIONS = ['author.avatar'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $rating = $this->resource;

        return [
            'id' => $rating->id,
            'stars' => $rating->stars,
            'words' => $rating->words,
            'reply' => $rating->reply,
            'replied_at' => $rating->replied_at,
            'author' => new PersonResource($rating->author),
            'subject' => ['type' => $rating->subject_type, 'id' => $rating->subject_id],
            'created_at' => $rating->created_at,
            'deleted_at' => $this->when($rating->trashed(), $rating->deleted_at),
        ];
    }
}
