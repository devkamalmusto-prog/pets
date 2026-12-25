<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Identity\Application\Contracts\SmsGateway;

/** Texts leave from the queue, so the person never waits for the SMS company. */
final class SendText implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(private readonly string $phone, private readonly string $text) {}

    public function handle(SmsGateway $sms): void
    {
        $sms->send($this->phone, $this->text);
    }
}
