<?php

declare(strict_types=1);

namespace Modules\Chat\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Chat\Domain\Conversation;
use Modules\Chat\Domain\Participant;
use Modules\Directory\Domain\TeamChanged;
use Modules\Directory\Domain\WorkAbility;

/** Whoever may answer for a place takes part in all of its conversations, the earlier ones too. Whoever no longer may leaves them. */
final class SeatTeamMember
{
    public function handle(TeamChanged $event): void
    {
        $ofPlace = Conversation::query()->where('organization_id', $event->organizationId);

        if (! in_array(WorkAbility::Chat, $event->abilities, true)) {
            Participant::query()->where('user_id', $event->userId)->where('for_place', true)->whereIn('conversation_id', $ofPlace->select('id'))->forceDelete();

            return;
        }

        DB::table('conversation_participants')->insertOrIgnoreUsing(
            ['id', 'conversation_id', 'user_id', 'for_place', 'created_at', 'updated_at'],
            $ofPlace->whereDoesntHave('participants', fn (Builder $q) => $q->where('user_id', $event->userId))
                ->selectRaw('gen_random_uuid(), id, ?::uuid, true, now(), now()', [$event->userId]),
        );
    }
}
