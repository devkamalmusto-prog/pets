<?php

declare(strict_types=1);

namespace Modules\Community\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Community\Application\Feed;
use Modules\Community\Application\PostTags;
use Modules\Community\Application\RankPosts;
use Modules\Community\Domain\Group;
use Modules\Community\Http\Requests\FeedRequest;
use Modules\Community\Http\Resources\CommentResource;
use Modules\Community\Http\Resources\GroupResource;
use Modules\Community\Http\Resources\PostResource;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** Reading the community needs no account. Signed-in readers also see their own likes and follows. */
final class FeedController
{
    public function __construct(private readonly Feed $feed) {}

    public function index(FeedRequest $request, RankPosts $rank): JsonResponse
    {
        $filters = $request->validated();
        if (! in_array($request->input('sort'), ['for_you', 'top'], true)) {
            return ApiResponse::page($this->feed->query($this->reader($request), $filters)->cursorPaginate($request->perPage()), PostResource::class);
        }
        ['posts' => $posts, 'next' => $next] = $rank->page($this->reader($request), $filters, $request->input('cursor'), $request->perPage());

        return ApiResponse::ok(PostResource::collection($posts), meta: ['per_page' => $request->perPage(), 'next_cursor' => $next]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(new PostResource($this->feed->query($this->reader($request))->findOrFail($id)));
    }

    public function comments(ListRequest $request, string $id): JsonResponse
    {
        $page = $this->feed->visibleTo($this->reader($request))->findOrFail($id)->comments()
            ->whereNull('parent_id')->with(['user.avatar', 'replies.user.avatar'])->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, CommentResource::class);
    }

    /** What people talk about, for the row of tags above the feed. */
    public function tags(PostTags $tags): JsonResponse
    {
        return ApiResponse::ok($tags->trending());
    }

    public function groups(FeedRequest $request): JsonResponse
    {
        $page = $this->groupQuery($request)
            ->when($request->term(), fn (Builder $q, string $term) => $q->where('name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->when($request->input('species_id'), fn (Builder $q, string $id) => $q->where('species_id', $id))
            ->when($request->input('governorate_id'), fn (Builder $q, string $id) => $q->where('governorate_id', $id))
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, GroupResource::class);
    }

    public function group(Request $request, string $slug): JsonResponse
    {
        return ApiResponse::ok(new GroupResource($this->groupQuery($request)->where('slug', $slug)->firstOrFail()));
    }

    public function person(string $slug): JsonResponse
    {
        $person = User::query()->where('slug', $slug)->with(['avatar', 'governorate'])->firstOrFail();

        return ApiResponse::ok([
            ...(new PersonResource($person))->resolve(),
            'bio' => $person->bio,
            'governorate' => $person->governorate ? (string) $person->governorate->name : null,
            'followers_count' => $person->followers_count,
            'takes_messages' => $person->takesMessages(),
            'joined_at' => $person->created_at,
        ]);
    }

    /** @return Builder<Group> */
    private function groupQuery(Request $request): Builder
    {
        $reader = $this->reader($request);

        return Group::query()->select('community_groups.*')->with(GroupResource::RELATIONS)
            ->when($reader, fn (Builder $q, User $user) => $q->selectRaw(
                'EXISTS (SELECT 1 FROM group_members m WHERE m.group_id = community_groups.id AND m.user_id = ?) AS joined', [$user->id],
            ));
    }

    private function reader(Request $request): ?User
    {
        return $request->user('sanctum');
    }
}
