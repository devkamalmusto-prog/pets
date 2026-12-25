<?php

declare(strict_types=1);

namespace Modules\Chat\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Chat\Application\SeatTeamMember;
use Modules\Chat\Application\StickerList;
use Modules\Chat\Application\StickerPackList;
use Modules\Chat\Domain\Conversation;
use Modules\Chat\Domain\Message;
use Modules\Chat\Domain\Participant;
use Modules\Chat\Domain\Sticker;
use Modules\Chat\Domain\StickerPack;
use Modules\Directory\Domain\TeamChanged;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class ChatServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'conversation' => Conversation::class, 'participant' => Participant::class, 'message' => Message::class,
            'sticker' => Sticker::class, 'sticker_pack' => StickerPack::class,
        ]);

        Broadcast::channel('person.{id}', static fn (User $user, string $id): bool => $user->id === $id);
        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute($this->app->make(Settings::class)->int('chat.per_minute'))->by('chat:'.$request->user()?->getAuthIdentifier()));

        Event::listen(TeamChanged::class, SeatTeamMember::class);

        $references = $this->app->make(ReferenceRegistry::class);
        $references->add(new StickerPackList);
        $references->add(new StickerList);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('chat', 'message-circle', fn (): array => [
            Field::number('per_minute', 5, 600)->required()->default(60),
        ]));
    }
}
