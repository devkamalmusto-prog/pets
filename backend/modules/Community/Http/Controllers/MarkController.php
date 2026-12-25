<?php

declare(strict_types=1);

namespace Modules\Community\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Community\Application\Feed;
use Modules\Community\Http\Requests\SeenRequest;
use Modules\Shared\Http\ApiResponse;

/** What a reader does with a post for themselves alone: saw it, keeps it, or wants no more of it. */
final class MarkController
{
    public function __construct(private readonly Feed $feed) {}

    /** Sent in bunches while the reader scrolls. */
    public function seen(SeenRequest $request): JsonResponse
    {
        $rows = array_map(fn (string $id): array => ['user_id' => $request->user()->id, 'post_id' => $id, 'seen_at' => now()], $this->known($request->validated('ids')));
        DB::table('post_marks')->upsert($rows, ['user_id', 'post_id'], ['seen_at' => DB::raw('COALESCE(post_marks.seen_at, excluded.seen_at)')]);

        return ApiResponse::ok();
    }

    public function save(Request $request, string $id): JsonResponse
    {
        $post = $this->feed->visibleTo($request->user())->findOrFail($id);
        $saved = ! (bool) ($post->getAttributes()['saved'] ?? false);
        $this->mark($request, $post->id, ['saved_at' => $saved ? now() : null]);

        return ApiResponse::ok(['saved' => $saved], __($saved ? 'community::messages.saved' : 'community::messages.unsaved'));
    }

    public function hide(Request $request, string $id): JsonResponse
    {
        $this->mark($request, $this->feed->visibleTo($request->user())->findOrFail($id)->id, ['is_hidden' => true]);

        return ApiResponse::ok(message: __('community::messages.hidden'));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        DB::table('post_marks')->where('user_id', $request->user()->id)->where('post_id', $id)->update(['is_hidden' => false]);

        return ApiResponse::ok(message: __('community::messages.shown'));
    }

    /** @param array<string, mixed> $values */
    private function mark(Request $request, string $postId, array $values): void
    {
        DB::table('post_marks')->updateOrInsert(['user_id' => $request->user()->id, 'post_id' => $postId], $values);
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    private function known(array $ids): array
    {
        return array_values(DB::table('posts')->whereIn('id', $ids)->pluck('id')->map(strval(...))->all());
    }
}
