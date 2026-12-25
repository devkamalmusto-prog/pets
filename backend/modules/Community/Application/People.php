<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Application\Blocks;
use Modules\Identity\Domain\User;
use Modules\Identity\Domain\UserStatus;

/** Finding other people: to write to, to follow, or among those already followed. */
final class People
{
    /** @return Builder<User> */
    public function find(User $me, ?string $term): Builder
    {
        return $this->others($me)->when($term, fn (Builder $q, string $t) => $q->where('users.name', 'ilike', '%'.addcslashes($t, '%_\\').'%'))
            ->orderByRaw('(users.governorate_id IS NOT DISTINCT FROM ?) DESC', [$me->governorate_id])->orderByDesc('followers_count')->orderByDesc('users.id');
    }

    /**
     * People with something to show, near first, whom the person does not follow yet.
     *
     * @return Builder<User>
     */
    public function suggested(User $me): Builder
    {
        return $this->find($me, null)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('follows')->where('user_id', $me->id)->where('target_type', 'user')->whereColumn('target_id', 'users.id'))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('pets')->whereColumn('owner_id', 'users.id')->where('is_public', true)->whereNull('deleted_at'));
    }

    /** @return Builder<User> */
    public function followersOf(User $me): Builder
    {
        return $this->others($me)->whereIn('users.id', DB::table('follows')->where('target_type', 'user')->where('target_id', $me->id)->select('user_id'))->orderByDesc('users.id');
    }

    /** @return Builder<User> */
    public function followedBy(User $me): Builder
    {
        return $this->others($me)->whereIn('users.id', DB::table('follows')->where('target_type', 'user')->where('user_id', $me->id)->select('target_id'))->orderByDesc('users.id');
    }

    /** @return Builder<User> */
    private function others(User $me): Builder
    {
        return User::query()->whereKeyNot($me->id)->where('status', UserStatus::Active)->with(['avatar', 'governorate'])
            ->tap(fn (Builder $q) => Blocks::hide($q->getQuery(), $me->id, 'users.id'));
    }
}
