<?php

declare(strict_types=1);

namespace Modules\Community\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Community\Application\Feed;
use Modules\Community\Application\PublishPost;
use Modules\Community\Application\Toggle;
use Modules\Community\Domain\Comment;
use Modules\Community\Domain\Post;
use Modules\Community\Http\Requests\CommentRequest;
use Modules\Community\Http\Requests\SavePostRequest;
use Modules\Community\Http\Resources\CommentResource;
use Modules\Community\Http\Resources\PostResource;
use Modules\Identity\Application\Notify;
use Modules\Shared\Application\TrashBin;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class PostController
{
    public function __construct(private readonly Feed $feed) {}

    public function mine(ListRequest $request): JsonResponse
    {
        $page = $this->own($request)->with(Feed::RELATIONS)
            ->when($request->trashed(), fn (Builder $q) => $q->onlyTrashed())
            ->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, PostResource::class);
    }

    public function store(SavePostRequest $request, PublishPost $publish): JsonResponse
    {
        $post = $publish->handle($request->user(), $request->validated());

        return ApiResponse::created(new PostResource($post->load(Feed::RELATIONS)), __('community::messages.published'));
    }

    public function update(SavePostRequest $request, string $id, PublishPost $publish): JsonResponse
    {
        $post = $publish->handle($request->user(), $request->validated(), $this->own($request)->findOrFail($id));

        return ApiResponse::ok(new PostResource($post->load(Feed::RELATIONS)), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->own($request)->findOrFail($id)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(Request $request, string $id, TrashBin $trash): JsonResponse
    {
        $trash->restore($this->own($request), $id);

        return ApiResponse::ok(message: __('shared::messages.restored'));
    }

    public function purge(Request $request, string $id, TrashBin $trash): JsonResponse
    {
        $trash->purge($this->own($request), $id);

        return ApiResponse::ok(message: __('shared::messages.purged'));
    }

    public function react(Request $request, string $id, Toggle $toggle, Notify $notify): JsonResponse
    {
        $post = $this->feed->visibleTo($request->user())->findOrFail($id);
        $on = $toggle->handle('post_reactions', ['post_id' => $post->id, 'user_id' => $request->user()->id], $post, 'reactions_count');
        $count = (int) Post::query()->whereKey($post->id)->value('reactions_count');
        if ($on && $post->author_id !== $request->user()->id) {
            $notify->gather($post->author, $count - 1, 'community::notifications.liked', ['person' => $request->user()->name], "/community/{$post->id}", 'heart');
        }

        return ApiResponse::ok(['reacted' => $on, 'reactions_count' => $count]);
    }

    public function comment(CommentRequest $request, string $id, Notify $notify): JsonResponse
    {
        $user = $request->user();
        $post = $this->feed->visibleTo($user)->with('author')->findOrFail($id);
        $comment = DB::transaction(function () use ($post, $user, $request): Comment {
            Post::query()->whereKey($post->id)->toBase()->increment('comments_count');

            return $post->comments()->create([...$request->validated(), 'user_id' => $user->id])->refresh();
        });

        if ($post->author_id !== $user->id) {
            $notify->handle($post->author, 'community::notifications.commented', ['person' => $user->name], "/community/{$post->id}", 'message-circle');
        }

        $answered = $comment->parent_id === null ? null : Comment::query()->with('user')->find($comment->parent_id)?->user;
        if ($answered !== null && ! in_array($answered->id, [$user->id, $post->author_id], true)) {
            $notify->handle($answered, 'community::notifications.replied', ['person' => $user->name], "/community/{$post->id}", 'message-circle');
        }

        return ApiResponse::created(new CommentResource($comment->load('user.avatar')));
    }

    /** The writer of a comment and the owner of the post may both remove it. */
    public function removeComment(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;
        $comment = Comment::query()->where(fn (Builder $q) => $q->where('user_id', $userId)->orWhereRelation('post', 'author_id', $userId))->findOrFail($id);

        DB::transaction(function () use ($comment): void {
            $comment->delete();
            Post::query()->whereKey($comment->post_id)->toBase()->update(['comments_count' => DB::raw('GREATEST(comments_count - 1, 0)')]);
        });

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    /** @return Builder<Post> */
    private function own(Request $request): Builder
    {
        return Post::query()->where('author_id', $request->user()->id);
    }
}
