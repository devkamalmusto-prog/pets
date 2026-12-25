<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class CodeMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $text) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('identity::messages.code_subject'));
    }

    public function content(): Content
    {
        $direction = app()->getLocale() === 'ar' ? 'rtl' : 'ltr';

        return new Content(htmlString: '<p dir="'.$direction.'" style="font:16px sans-serif">'.e($this->text).'</p>');
    }
}
