<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Identity\Domain\CodePurpose;

final class CodeMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(private readonly CodePurpose $purpose, private readonly string $code, private readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('identity::messages.code_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'shared::mail', with: [
            'title' => __('identity::messages.code_subject'),
            'text' => __("identity::messages.mail_{$this->purpose->value}", ['minutes' => $this->minutes]),
            'code' => $this->code,
        ]);
    }
}
