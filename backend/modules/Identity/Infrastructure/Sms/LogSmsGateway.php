<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Sms;

use Illuminate\Support\Facades\Log;
use Modules\Identity\Application\Contracts\SmsGateway;

/** Stands in until a provider is chosen: bind another SmsGateway and nothing else changes. */
final class LogSmsGateway implements SmsGateway
{
    public function send(string $phone, string $text): void
    {
        if (! app()->isProduction()) {
            Log::info('sms', ['to' => $phone, 'text' => $text]);

            return;
        }

        Log::warning('No SMS provider is set up, so a message was not sent.');
    }
}
