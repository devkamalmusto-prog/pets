<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Chat\Http\Requests\BlockRequest;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

/** People who may no longer write to each other. */
final class BlockController
{
    public function index(Request $request): JsonResponse
    {
        $people = User::query()->whereIn('id', DB::table('chat_blocks')->where('user_id', $request->user()->id)->select('blocked_id'))
            ->with('avatar')->orderBy('name')->limit(200)->get();

        return ApiResponse::ok(PersonResource::collection($people));
    }

    public function store(BlockRequest $request): JsonResponse
    {
        if ($request->validated('person_id') === $request->user()->id) {
            throw BusinessException::because('chat::errors.yourself', 422);
        }
        DB::table('chat_blocks')->insertOrIgnore(['user_id' => $request->user()->id, 'blocked_id' => $request->validated('person_id')]);

        return ApiResponse::created(null, __('chat::messages.blocked'));
    }

    public function destroy(Request $request, string $person): JsonResponse
    {
        DB::table('chat_blocks')->where('user_id', $request->user()->id)->where('blocked_id', $person)->delete();

        return ApiResponse::ok(message: __('chat::messages.unblocked'));
    }
}
