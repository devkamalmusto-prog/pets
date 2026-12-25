<?php

declare(strict_types=1);

namespace Modules\Chat\Application;

use Illuminate\Support\Facades\DB;
use Modules\Chat\Domain\Conversation;
use Modules\Chat\Domain\Participant;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;

/** Who talks to whom. Each pair has one conversation, and a place answers through everyone its manager lets answer. */
final class Conversations
{
    public function __construct(private readonly OrganizationAccess $organizations) {}

    public function withPerson(User $me, User $other): Conversation
    {
        if ($me->is($other)) {
            throw BusinessException::because('chat::errors.yourself', 422);
        }
        $pair = [$me->id, $other->id];
        sort($pair);
        $conversation = Conversation::query()->where('key', implode(':', $pair))->first();
        if ($conversation === null) {
            $this->ensureOpen($me->id, $other->id);
            if (! $other->takesMessages()) {
                throw BusinessException::because('chat::errors.not_taking', 403);
            }
            $conversation = $this->start(['key' => implode(':', $pair)], [$me->id => false, $other->id => false]);
        }

        return $conversation;
    }

    public function withPlace(User $me, Organization $place): Conversation
    {
        $team = $place->team(WorkAbility::Chat);
        if (in_array($me->id, $team, true)) {
            throw BusinessException::because('chat::errors.yourself', 422);
        }

        return Conversation::query()->where('key', "{$place->id}:{$me->id}")->first()
            ?? $this->start(['key' => "{$place->id}:{$me->id}", 'organization_id' => $place->id], [$me->id => false, ...array_fill_keys($team, true)]);
    }

    /** The place writes first, for example to a client who booked. */
    public function fromPlace(User $me, string $organizationId, User $client): Conversation
    {
        $place = $this->organizations->represented($me, $organizationId, WorkAbility::Chat);

        return $this->withPlace($client, $place->load('members'));
    }

    /** The person's own side. Someone who left the team no longer sees the place's conversations. */
    public function side(User $me, string $conversationId): Participant
    {
        $side = Participant::query()->where('conversation_id', $conversationId)->where('user_id', $me->id)->with('conversation')->firstOrFail();
        if ($side->for_place) {
            $this->organizations->represented($me, (string) $side->conversation->organization_id, WorkAbility::Chat);
        }

        return $side;
    }

    /** Before each message: people who joined the team take part, and people who left it no longer hear a word. */
    public function refreshTeam(Conversation $conversation): void
    {
        $place = $conversation->organization_id === null ? null : Organization::query()->with('members')->find($conversation->organization_id);
        if ($place !== null) {
            $team = $place->team(WorkAbility::Chat);
            $conversation->participants()->where('for_place', true)->whereNotIn('user_id', $team)->forceDelete();
            foreach (array_diff($team, $conversation->people()) as $id) {
                $conversation->participants()->createOrFirst(['user_id' => $id], ['for_place' => true]);
            }
        }
    }

    public function ensureOpen(string $one, string $other): void
    {
        $blocked = DB::table('chat_blocks')->where(fn ($q) => $q->where('user_id', $one)->where('blocked_id', $other))
            ->orWhere(fn ($q) => $q->where('user_id', $other)->where('blocked_id', $one))->exists();
        if ($blocked) {
            throw BusinessException::because('chat::errors.blocked', 403);
        }
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, bool>  $people  id => answers for the place
     */
    private function start(array $fields, array $people): Conversation
    {
        return DB::transaction(function () use ($fields, $people): Conversation {
            $conversation = Conversation::query()->createOrFirst(['key' => $fields['key']], $fields);
            foreach ($people as $id => $forPlace) {
                $conversation->participants()->createOrFirst(['user_id' => $id], ['for_place' => $forPlace]);
            }

            return $conversation;
        });
    }
}
