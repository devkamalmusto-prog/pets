<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Chat\Domain\Message;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Media\Http\MediaResource;

/** @property Message $resource */
final class MessageResource extends JsonResource
{
    public const array RELATIONS = ['sender.avatar', 'sticker.picture', 'attachments', 'replyTo.sender'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $message = $this->resource;
        $gone = $message->trashed();

        return [
            'id' => $message->id,
            'key' => $message->key,
            'sender' => (new PersonResource($message->sender))->resolve(),
            'for_place' => $message->for_place,
            'body' => $gone ? null : $message->body,
            'sticker' => $gone || ! $message->sticker ? null : (new StickerResource($message->sticker))->resolve(),
            'photos' => $gone ? [] : MediaResource::collection($message->attachments)->resolve(),
            'link' => $gone ? null : $message->link,
            'reply_to' => $gone || ! $message->replyTo ? null : [
                'id' => $message->replyTo->id, 'name' => $message->replyTo->sender->name, 'text' => $message->replyTo->body,
            ],
            'removed' => $gone,
            'created_at' => $message->created_at,
        ];
    }
}
