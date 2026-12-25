<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure\Push;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Modules\Messaging\Application\Contracts\PushSender;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Domain\PushMessage;
use Modules\Shared\Domain\BusinessException;

/** Firebase Cloud Messaging, HTTP v1. It takes one request per device, so many travel side by side. */
final class FcmSender implements PushSender
{
    private const int TOGETHER = 40;

    public function __construct(private readonly MessagingSettings $settings) {}

    public function send(Collection $devices, PushMessage $message): int
    {
        if ($devices->isEmpty()) {
            return 0;
        }

        $account = ServiceAccount::from($this->settings->of(Channel::Push)['service_account'])
            ?? throw BusinessException::because('messaging::errors.push_not_ready', 409);
        $url = "https://fcm.googleapis.com/v1/projects/{$account->project}/messages:send";
        $token = $account->accessToken();

        return $devices->chunk(self::TOGETHER)->sum(function (Collection $some) use ($url, $token, $message): int {
            $answers = Http::pool(fn (Pool $pool): array => $some
                ->map(fn (Device $device) => $pool->as($device->id)->withToken($token)->timeout(15)->post($url, ['message' => $this->payload($device, $message)]))
                ->all());

            return $this->settle($answers);
        });
    }

    /** @return array<string, mixed> */
    private function payload(Device $device, PushMessage $message): array
    {
        return [
            'token' => $device->token,
            'notification' => ['title' => $message->title, 'body' => $message->text],
            'data' => ['link' => $message->link],
            ...match ($device->platform) {
                'android' => ['android' => ['priority' => 'high', 'notification' => ['channel_id' => 'pety', 'color' => '#3e0a69']]],
                'ios' => ['apns' => ['payload' => ['aps' => ['sound' => 'default']]]],
                default => ['webpush' => ['fcm_options' => ['link' => config('pety.web_url').$message->link]]],
            },
        ];
    }

    /**
     * Counts what arrived and forgets devices that no longer exist.
     *
     * @param  array<string, mixed>  $answers  by device id
     */
    private function settle(array $answers): int
    {
        $gone = array_keys(array_filter($answers, fn (mixed $answer): bool => $answer instanceof Response && $answer->notFound()));
        if ($gone !== []) {
            Device::query()->whereKey($gone)->forceDelete();
        }

        return count(array_filter($answers, fn (mixed $answer): bool => $answer instanceof Response && $answer->successful()));
    }
}
