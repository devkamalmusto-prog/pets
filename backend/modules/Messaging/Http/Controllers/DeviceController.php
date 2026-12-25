<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Http\Requests\DeviceRequest;
use Modules\Shared\Http\ApiResponse;

/** The phone or browser this person is holding. It belongs to the sign-in, so signing out stops its messages. */
final class DeviceController
{
    /** What the app needs to ask for messages. Null while push is switched off. */
    public function config(MessagingSettings $settings): JsonResponse
    {
        return ApiResponse::ok($settings->pushClient());
    }

    public function store(DeviceRequest $request): JsonResponse
    {
        $device = $request->validated();
        $signIn = $request->user()->currentAccessToken()->getKey();

        // The same phone may have been used by someone else before.
        Device::query()->where('token', $device['token'])->where('access_token_id', '<>', $signIn)->forceDelete();
        Device::query()->updateOrCreate(['access_token_id' => $signIn], [...$device, 'user_id' => $request->user()->id]);

        return ApiResponse::ok(message: __('messaging::messages.device_saved'));
    }

    public function destroy(Request $request): JsonResponse
    {
        Device::query()->where('access_token_id', $request->user()->currentAccessToken()->getKey())->forceDelete();

        return ApiResponse::ok(message: __('messaging::messages.device_removed'));
    }
}
