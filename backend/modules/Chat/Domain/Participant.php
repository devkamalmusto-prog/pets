<?php

declare(strict_types=1);

namespace Modules\Chat\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;

/**
 * One person's side of a conversation.
 *
 * @property string $conversation_id
 * @property string $user_id
 * @property bool $for_place answers in the name of the organization
 * @property int $unread
 * @property CarbonImmutable|null $read_at
 * @property bool $muted
 * @property CarbonImmutable|null $hidden_at
 * @property-read User $user
 * @property-read Conversation $conversation
 */
final class Participant extends Model
{
    protected $table = 'conversation_participants';

    protected function casts(): array
    {
        return ['for_place' => 'boolean', 'unread' => 'integer', 'muted' => 'boolean', 'read_at' => 'immutable_datetime', 'hidden_at' => 'immutable_datetime'];
    }

    /**
     * A person's sides, without the conversations of places they no longer work at.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOf(Builder $query, string $userId): void
    {
        $query->where('conversation_participants.user_id', $userId)->where(fn (Builder $q) => $q->where('for_place', false)
            ->orWhereExists(fn ($member) => $member->selectRaw('1')->from('organization_members AS m')->join('conversations AS c', 'c.organization_id', '=', 'm.organization_id')
                ->whereColumn('c.id', 'conversation_participants.conversation_id')->where('m.user_id', $userId)->whereNotNull('m.accepted_at')->whereNull('m.deleted_at')));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
