<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A short message with an optional button that opens the platform. */
final class NoticeMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $title, private readonly string $text, private readonly ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'shared::mail', with: ['title' => $this->title, 'text' => $this->text, 'link' => $this->link]);
    }
}
