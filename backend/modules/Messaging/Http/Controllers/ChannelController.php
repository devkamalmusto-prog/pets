<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Application\TestChannel;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Http\Requests\SaveChannelRequest;
use Modules\Messaging\Http\Requests\TestChannelRequest;
use Modules\Shared\Http\ApiResponse;

final class ChannelController
{
    public function index(MessagingSettings $settings): JsonResponse
    {
        return ApiResponse::ok([
            ...collect(Channel::cases())->mapWithKeys(fn (Channel $channel): array => [$channel->value => $settings->shown($channel)])->all(),
            'trial_code' => $settings->trialCode(),
            'devices' => (object) Device::query()->selectRaw('platform, count(*) as total')->groupBy('platform')->pluck('total', 'platform')->all(),
        ]);
    }

    public function update(SaveChannelRequest $request, MessagingSettings $settings): JsonResponse
    {
        $settings->save($request->channel(), $request->fields());

        return ApiResponse::ok($settings->shown($request->channel()), __('messaging::messages.saved'));
    }

    public function test(TestChannelRequest $request, TestChannel $test): JsonResponse
    {
        $test->handle($request->channel(), $request->user(), $request->validated('to'));

        return ApiResponse::ok(message: __('messaging::messages.test_sent'));
    }
}
