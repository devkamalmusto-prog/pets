<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure\Sms;

use Illuminate\Support\Facades\Http;
use Modules\Identity\Application\Contracts\SmsGateway;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Channel;

/** Speaks to any SMS company with a web address, as the admin area describes it. */
final class PlatformSmsGateway implements SmsGateway
{
    private const int TIMEOUT = 15;

    public function __construct(private readonly MessagingSettings $settings) {}

    public function send(string $phone, string $text): void
    {
        $values = $this->settings->of(Channel::Sms);
        $fields = [...$values['extra'] ?? [], $values['to_field'] => $phone, $values['text_field'] => $text];

        $request = Http::timeout(self::TIMEOUT)->withoutRedirecting()->acceptJson()
            ->when($values['auth_header'], fn ($http, string $key) => $http->withHeader('Authorization', $key));

        ($values['method'] === 'get'
            ? $request->get($values['url'], $fields)
            : $request->send('POST', $values['url'], [$values['format'] === 'form' ? 'form_params' : 'json' => $fields])
        )->throw();
    }

    public function trialCode(): ?string
    {
        return $this->settings->trialCode();
    }
}
