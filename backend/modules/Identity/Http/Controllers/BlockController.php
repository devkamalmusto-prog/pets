<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Requests\BlockRequest;
use Modules\Identity\Http\Resources\PersonResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

/** Two people who blocked each other can neither write to nor see one another. */
final class BlockController
{
    public function index(Request $request): JsonResponse
    {
        $people = User::query()->whereIn('id', DB::table('user_blocks')->where('user_id', $request->user()->id)->select('blocked_id'))
            ->with('avatar')->orderBy('name')->limit(200)->get();

        return ApiResponse::ok(PersonResource::collection($people));
    }

    public function store(BlockRequest $request): JsonResponse
    {
        if ($request->validated('person_id') === $request->user()->id) {
            throw BusinessException::because('identity::errors.block_yourself', 422);
        }
        DB::table('user_blocks')->insertOrIgnore(['user_id' => $request->user()->id, 'blocked_id' => $request->validated('person_id')]);

        return ApiResponse::created(null, __('identity::messages.blocked'));
    }

    public function destroy(Request $request, string $person): JsonResponse
    {
        DB::table('user_blocks')->where('user_id', $request->user()->id)->where('blocked_id', $person)->delete();

        return ApiResponse::ok(message: __('identity::messages.unblocked'));
    }
}
