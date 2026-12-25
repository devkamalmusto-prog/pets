<?php

declare(strict_types=1);

namespace Modules\Messaging\Application;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\UserStatus;
use Modules\Identity\Infrastructure\Mail\NoticeMail;
use Modules\Messaging\Application\Contracts\PushSender;
use Modules\Messaging\Domain\Broadcast;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Domain\PushMessage;

/** Reaches the next few hundred people, then queues itself for the ones after them. */
final class DeliverBroadcast implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const int BATCH = 500;

    /** Repeating a batch would tell the same people twice. */
    public int $tries = 1;

    public function __construct(private readonly string $broadcastId, private readonly ?string $after = null) {}

    /** @return Builder<User> */
    public static function audience(Broadcast $broadcast): Builder
    {
        return User::query()->where('status', UserStatus::Active)
            ->when($broadcast->role_id, fn (Builder $q, string $role) => $q->where('role_id', $role))
            ->when($broadcast->governorate_id, fn (Builder $q, string $place) => $q->where('governorate_id', $place));
    }

    public function handle(PushSender $push, MessagingSettings $settings): void
    {
        $broadcast = Broadcast::query()->find($this->broadcastId);
        if ($broadcast === null) {
            return;
        }

        $people = self::audience($broadcast)
            ->select(['id', 'email', 'locale', 'settings'])
            ->when($this->after, fn (Builder $q, string $id) => $q->where('id', '>', $id))
            ->orderBy('id')->limit(self::BATCH)->get()->toBase();

        $this->list($broadcast, $people);
        $pushed = $broadcast->push && $settings->isOn(Channel::Push) ? $this->push($broadcast, $people, $push) : 0;
        if ($broadcast->mail && $settings->isOn(Channel::Mail)) {
            $this->mail($broadcast, $people);
        }

        $more = $people->count() === self::BATCH;
        $broadcast->incrementEach(['people_count' => $people->count(), 'pushed_count' => $pushed], ['finished' => ! $more]);
        if ($more) {
            self::dispatch($broadcast->id, $people->last()->id);
        }
    }

    /** @param Collection<int, User> $people */
    private function list(Broadcast $broadcast, Collection $people): void
    {
        $data = json_encode(['text' => $broadcast->text->values, 'link' => $broadcast->link, 'icon' => 'megaphone'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $row = ['type' => Broadcast::class, 'notifiable_type' => (new User)->getMorphClass(), 'data' => $data, 'created_at' => now(), 'updated_at' => now()];
        DB::table('notifications')->insert($people->map(fn (User $person): array => ['id' => (string) Str::uuid7(), 'notifiable_id' => $person->id, ...$row])->all());
    }

    /** @param Collection<int, User> $people */
    private function push(Broadcast $broadcast, Collection $people, PushSender $push): int
    {
        $locales = $people->filter->allows('push')->pluck('locale', 'id');

        return Device::query()->whereIn('user_id', $locales->keys())->get()->toBase()
            ->groupBy(fn (Device $device): string => $locales[$device->user_id])
            ->map(fn (Collection $devices, string $locale): int => $push->send(
                $devices, new PushMessage(__('shared::messages.brand', locale: $locale), $broadcast->text->in($locale), $broadcast->link),
            ))->sum();
    }

    /** @param Collection<int, User> $people */
    private function mail(Broadcast $broadcast, Collection $people): void
    {
        foreach ($people->filter(fn (User $person): bool => $person->email !== null && $person->allows('mail')) as $person) {
            Mail::to($person->email)->locale($person->locale)->queue(new NoticeMail(
                __('shared::messages.brand', locale: $person->locale), $broadcast->text->in($person->locale), config('pety.web_url').$broadcast->link,
            ));
        }
    }
}
