<?php

declare(strict_types=1);

namespace Modules\Chat\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Chat\Domain\Message;
use Modules\Chat\Domain\Participant;
use Modules\Chat\Http\Resources\MessageResource;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Media\Application\AttachMedia;
use Modules\Shared\Application\Live;

/** Writes a message, counts it for everyone else and shows it on their open pages at once. */
final class SendMessage
{
    public function __construct(
        private readonly Conversations $conversations,
        private readonly AttachMedia $attach,
        private readonly Live $live,
        private readonly Notify $notify,
    ) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $sender, Participant $side, array $fields): Message
    {
        $sent = Message::query()->where('sender_id', $sender->id)->where('key', $fields['key'])->first();
        if ($sent !== null) {
            return $sent->load(MessageResource::RELATIONS);
        }
        $conversation = $side->conversation;
        if ($conversation->organization_id === null) {
            $other = $conversation->participants()->whereKeyNot($side->id)->value('user_id');
            $this->conversations->ensureOpen($sender->id, (string) $other);
        } else {
            $this->conversations->refreshTeam($conversation);
        }

        $message = DB::transaction(function () use ($sender, $side, $conversation, $fields): Message {
            $message = $conversation->messages()->create([...Arr::except($fields, 'attachments'), 'sender_id' => $sender->id, 'for_place' => $side->for_place]);
            $this->attach->handle($message, $fields['attachments'] ?? []);
            $conversation->update(['last_message_id' => $message->id, 'last_at' => $message->created_at]);
            $conversation->participants()->whereKeyNot($side->id)->toBase()->update(['unread' => DB::raw('unread + 1'), 'hidden_at' => null]);
            $side->update(['unread' => 0, 'read_at' => now(), 'hidden_at' => null]);

            return $message;
        });

        $message->load(MessageResource::RELATIONS);
        $others = $conversation->participants()->with('user')->whereNot('user_id', $sender->id)->get();
        $this->live->tell($conversation->people(), 'message', ['conversation_id' => $conversation->id, 'message' => (new MessageResource($message))->resolve()]);
        $name = $side->for_place ? (string) $conversation->organization?->name : $sender->name;
        $this->notify->ring($others->reject->muted->pluck('user'), 'chat::notifications.message', ['name' => $name, 'text' => $this->short($message)], "/chat/{$conversation->id}", 'message-circle');

        return $message;
    }

    /** Taken back for everyone: the bubble stays, its content does not. */
    public function takeBack(Message $message): void
    {
        $message->delete();
        $this->live->tell($message->conversation->people(), 'message_removed', ['conversation_id' => $message->conversation_id, 'id' => $message->id]);
    }

    private function short(Message $message): string
    {
        return mb_strimwidth($message->body ?? $message->link['title'] ?? ($message->sticker ? (string) $message->sticker->name : '📷'), 0, 90, '…');
    }
}
