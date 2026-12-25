<?php

declare(strict_types=1);

namespace Modules\Community\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Community\Domain\Post;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Media\Http\MediaResource;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Post $resource */
final class PostResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $post = $this->resource;

        return [
            'id' => $post->id,
            'body' => $post->body,
            'visibility' => $post->visibility,
            'author' => new PersonResource($post->author),
            'organization' => $post->organization ? [
                'id' => $post->organization->id,
                'name' => $post->organization->name,
                'slug' => $post->organization->slug,
                'logo' => MediaResource::of($post->organization->logo),
            ] : null,
            'group' => $post->group ? ['name' => $post->group->name, 'slug' => $post->group->slug] : null,
            'pets' => PetSummaryResource::collection($post->pets),
            'photos' => MediaResource::collection($post->attachments),
            'reactions_count' => $post->reactions_count,
            'comments_count' => $post->comments_count,
            'reacted' => (bool) ($post->getAttributes()['reacted'] ?? false),
            'saved' => (bool) ($post->getAttributes()['saved'] ?? false),
            'tags' => $post->tags,
            'mine' => $post->author_id === $request->user('sanctum')?->getKey(),
            'created_at' => $post->created_at,
            'deleted_at' => $post->deleted_at,
        ];
    }
}
