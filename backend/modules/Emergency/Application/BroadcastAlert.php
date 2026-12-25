<?php

declare(strict_types=1);

namespace Modules\Emergency\Application;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Emergency\Domain\AlertStatus;
use Modules\Emergency\Domain\LostAlert;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\UserStatus;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** Tells people around the place where the pet was last seen. The wider ring skips those already told. */
final class BroadcastAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const int BATCH = 200;

    public function __construct(private readonly string $alertId, private readonly int $km, private readonly int $alreadyKm) {}

    public function handle(Notify $notify): void
    {
        $alert = LostAlert::query()->with('pet')->find($this->alertId);

        if ($alert === null || $alert->status !== AlertStatus::Active || $alert->location === null) {
            return;
        }

        $told = 0;
        $this->neighbours($alert, $alert->location)->chunkById(self::BATCH, function (Collection $people) use ($notify, $alert, &$told): void {
            /** @var Collection<int, User> $people */
            $notify->handle($people, 'emergency::notifications.lost_nearby', ['pet' => $alert->pet->name], "/lost/{$alert->id}", 'siren');
            $told += $people->count();
        });

        $alert->update(['radius_km' => $this->km, 'notified_count' => $alert->notified_count + $told]);
    }

    /** @return Builder<User> */
    private function neighbours(LostAlert $alert, GeoPoint $center): Builder
    {
        return User::query()
            ->select(['id', 'locale'])
            ->where('status', UserStatus::Active)
            ->whereKeyNot($alert->reported_by)
            ->within($center, $this->km)
            ->when($this->alreadyKm > 0, fn (Builder $q) => $q->whereRaw(
                'NOT ST_DWithin(location, ST_GeogFromText(?), ?)', [$center->toEwkt(), $this->alreadyKm * 1000],
            ));
    }
}
