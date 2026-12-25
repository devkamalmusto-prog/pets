<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Modules\Identity\Application\Contracts\DeliveryRules;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Messaging\Application\Contracts\PushSender;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Application\NotificationKinds;
use Modules\Messaging\Domain\Broadcast;
use Modules\Messaging\Domain\ChannelSettings;
use Modules\Messaging\Domain\DeliveryRule;
use Modules\Messaging\Domain\Device;
use Modules\Messaging\Infrastructure\Mail\PlatformTransport;
use Modules\Messaging\Infrastructure\Push\FcmSender;
use Modules\Messaging\Infrastructure\Push\PushChannel;
use Modules\Messaging\Infrastructure\Sms\PlatformSmsGateway;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class MessagingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // One copy per request or queued job, so a notice to hundreds of people reads the settings once.
        $this->app->scoped(MessagingSettings::class);
        $this->app->scoped(NotificationKinds::class);
        $this->app->bind(DeliveryRules::class, NotificationKinds::class);
        $this->app->bind(SmsGateway::class, PlatformSmsGateway::class);
        $this->app->bind(PushSender::class, FcmSender::class);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['messaging_channel' => ChannelSettings::class, 'delivery_rule' => DeliveryRule::class, 'device' => Device::class, 'broadcast' => Broadcast::class]);
        Notification::extend('push', fn () => new PushChannel);
        Mail::extend('platform', fn (array $config) => new PlatformTransport($config['fallback']));
    }
}
