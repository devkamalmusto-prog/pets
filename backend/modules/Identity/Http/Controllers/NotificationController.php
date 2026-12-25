<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Identity\Http\Resources\NotificationResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class NotificationController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = $request->user()->notifications()->reorder()->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, NotificationResource::class);
    }

    public function read(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::ok();
    }
}
