<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Messaging\Application\NotificationKinds;
use Modules\Messaging\Http\Requests\SaveRuleRequest;
use Modules\Shared\Http\ApiResponse;

final class KindController
{
    public function index(NotificationKinds $kinds): JsonResponse
    {
        return ApiResponse::ok($kinds->all());
    }

    public function update(SaveRuleRequest $request, NotificationKinds $kinds): JsonResponse
    {
        $kinds->change($request->validated('key'), $request->boolean('push'), $request->boolean('mail'));

        return ApiResponse::ok(message: __('shared::messages.updated'));
    }
}
