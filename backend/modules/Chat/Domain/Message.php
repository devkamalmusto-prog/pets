<?php

declare(strict_types=1);

namespace Modules\Chat\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\HasAttachments;
use Modules\Shared\Domain\Contracts\Reportable;
use Modules\Shared\Domain\Model;

/**
 * @property string $conversation_id
 * @property string $sender_id
 * @property bool $for_place
 * @property string $key made by the sender's device, so a repeated send is still one message
 * @property string|null $body
 * @property string|null $sticker_id
 * @property array{to: string, title: string}|null $link a page of the platform the message points to
 * @property string|null $reply_to_id
 * @property-read User $sender
 * @property-read Sticker|null $sticker
 * @property-read Message|null $replyTo
 * @property-read Conversation $conversation
 */
final class Message extends Model implements Reportable
{
    use HasAttachments;

    protected $table = 'chat_messages';

    protected function casts(): array
    {
        return ['for_place' => 'boolean', 'link' => 'array'];
    }

    public function reportedText(): ?string
    {
        return $this->body ?? $this->link['title'] ?? null;
    }

    public function isSeenBy(string $userId): bool
    {
        return $this->conversation->participants()->where('user_id', $userId)->exists();
    }

    public function takeDown(): void
    {
        $this->delete();
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Sticker, $this> */
    public function sticker(): BelongsTo
    {
        return $this->belongsTo(Sticker::class)->withTrashed();
    }

    /** @return BelongsTo<Message, $this> */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }
}
