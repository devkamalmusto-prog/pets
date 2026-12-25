<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;

/** Follows a person, a pet, a vet or a place, or stops, and tells the people behind it. */
final class ToggleFollow
{
    public function __construct(private readonly Toggle $toggle, private readonly Notify $notify) {}

    /** @return bool whether the person follows it now */
    public function handle(User $me, string $type, Model $target): bool
    {
        $on = $this->toggle->handle('follows', ['user_id' => $me->id, 'target_type' => $type, 'target_id' => (string) $target->getKey()], $target, 'followers_count');
        if ($on) {
            [$people, $key, $name, $link] = $this->behind($target);
            $others = (int) $target->newQuery()->whereKey($target->getKey())->value('followers_count') - 1;
            foreach ($people->where('id', '!=', $me->id) as $person) {
                $this->notify->gather($person, $others, "community::notifications.{$key}", ['person' => $me->name, 'name' => $name], $link ?? "/people/{$me->slug}", 'user-plus');
            }
        }

        return $on;
    }

    /** @return array{Collection<int, User>, string, string, string|null} who hears about it, in which words, and where it leads */
    private function behind(Model $target): array
    {
        return match (true) {
            $target instanceof Pet => [collect([$target->owner])->filter(), 'followed_name', $target->name, "/pets/{$target->slug}"],
            $target instanceof Organization => [User::query()->findMany($target->load('members')->team(WorkAbility::Posts))->toBase(), 'followed_name', $target->name, "/directory/{$target->slug}"],
            $target instanceof VetProfile => [collect([$target->user]), 'followed', '', "/vets/{$target->slug}"],
            $target instanceof User => [collect([$target]), 'followed', '', "/people/{$target->slug}"],
            default => [collect(), 'followed', '', null],
        };
    }
}
