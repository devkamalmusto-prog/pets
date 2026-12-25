<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Chat\Domain\Participant;
use Modules\Media\Http\MediaResource;

/**
 * A conversation as one of its people sees it. A client sees the place, and the team sees the client.
 *
 * @property Participant $resource
 */
final class ConversationResource extends JsonResource
{
    public const array RELATIONS = [
        'conversation.organization.logo', 'conversation.participants.user.avatar', 'conversation.lastMessage.sender.avatar', 'conversation.lastMessage.sticker.picture',
        'conversation.lastMessage.attachments', 'conversation.lastMessage.replyTo.sender',
    ];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $side = $this->resource;
        $conversation = $side->conversation;
        $place = $conversation->organization;
        $other = $conversation->participants->first(fn (Participant $one): bool => $one->user_id !== $side->user_id && ! $one->for_place)?->user;
        $showsPlace = $place !== null && ! $side->for_place;

        return [
            'id' => $conversation->id,
            'name' => $showsPlace ? $place->name : $other?->name,
            'picture' => MediaResource::of($showsPlace ? $place->logo : $other?->avatar),
            'icon' => $showsPlace ? $place->kind->icon() : 'user',
            'to' => $showsPlace ? "/directory/{$place->slug}" : "/people/{$other?->slug}",
            'person_id' => $showsPlace ? null : $other?->id,
            'as_place' => $side->for_place ? ['id' => $place?->id, 'name' => $place?->name] : null,
            'last' => $conversation->lastMessage ? new MessageResource($conversation->lastMessage) : null,
            'last_at' => $conversation->last_at,
            'unread' => $side->unread,
            'muted' => $side->muted,
            'seen_at' => $conversation->participants->where('user_id', '!=', $side->user_id)->where('for_place', ! $side->for_place && $place !== null)->max('read_at'),
        ];
    }
}
