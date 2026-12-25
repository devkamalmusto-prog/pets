<?php

declare(strict_types=1);

namespace Modules\Messaging\Application;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Mail;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Identity\Domain\User;
use Modules\Identity\Infrastructure\Mail\NoticeMail;
use Modules\Messaging\Application\Contracts\PushSender;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Domain\PushMessage;
use Modules\Shared\Domain\BusinessException;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Sends one real message through a channel and tells what the other side answered. */
final class TestChannel
{
    private const int REASON_LENGTH = 200;

    public function __construct(private readonly MessagingSettings $settings, private readonly SmsGateway $sms, private readonly PushSender $push) {}

    public function handle(Channel $channel, User $admin, ?string $to): void
    {
        if (! $this->settings->isOn($channel)) {
            throw BusinessException::because('messaging::errors.channel_off', 409);
        }

        $text = __('messaging::messages.test');
        try {
            match ($channel) {
                Channel::Mail => Mail::to((string) $to)->sendNow(new NoticeMail(__('shared::messages.brand'), $text, config('pety.web_url'))),
                Channel::Sms => $this->sms->send((string) $to, $text),
                Channel::Push => $this->pushTo($admin, $text),
            };
        } catch (TransportExceptionInterface|RequestException|ConnectionException|RuntimeException $problem) {
            if ($problem instanceof BusinessException) {
                throw $problem;
            }
            throw BusinessException::because('messaging::errors.test_failed', 422, 'to', ['reason' => mb_substr($problem->getMessage(), 0, self::REASON_LENGTH)]);
        }
    }

    private function pushTo(User $admin, string $text): void
    {
        $devices = Device::query()->where('user_id', $admin->id)->get()->toBase();
        if ($devices->isEmpty()) {
            throw BusinessException::because('messaging::errors.no_device', 409);
        }

        if ($this->push->send($devices, new PushMessage(__('shared::messages.brand'), $text, '/admin/messaging')) === 0) {
            throw BusinessException::because('messaging::errors.test_failed', 422, 'to', ['reason' => __('messaging::errors.push_refused')]);
        }
    }
}
