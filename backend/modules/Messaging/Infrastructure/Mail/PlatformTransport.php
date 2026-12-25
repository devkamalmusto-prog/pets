<?php

declare(strict_types=1);

namespace Modules\Messaging\Infrastructure\Mail;

use Illuminate\Support\Facades\Mail;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Channel;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/** Sends through the SMTP server written in the admin area, or through the server's own mailer until there is one. */
final class PlatformTransport implements TransportInterface
{
    private const int TIMEOUT = 15;

    public function __construct(private readonly string $fallback) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        // Asked for each message, so a queue worker that has run for days still knows the latest settings.
        $values = app(MessagingSettings::class)->of(Channel::Mail);
        if (! $values['enabled']) {
            return Mail::createSymfonyTransport(config()->array("mail.mailers.{$this->fallback}"))->send($message, $envelope);
        }

        if ($message instanceof Email) {
            $message->from(new Address($values['from_address'], (string) $values['from_name']));
        }

        return $this->smtp($values)->send($message);
    }

    public function __toString(): string
    {
        return 'platform';
    }

    /** @param array<string, mixed> $values */
    private function smtp(array $values): EsmtpTransport
    {
        $smtp = new EsmtpTransport($values['host'], (int) $values['port'], $values['encryption'] === 'ssl', stream: (new SocketStream)->setTimeout(self::TIMEOUT));
        $smtp->setRequireTls($values['encryption'] === 'tls');
        $smtp->setAutoTls($values['encryption'] !== 'none');

        return $values['username'] === null ? $smtp : $smtp->setUsername($values['username'])->setPassword((string) $values['password']);
    }
}
