<?php

declare(strict_types=1);

namespace Modules\Messaging\Domain;

/** What a phone shows, and the page it opens. */
final readonly class PushMessage
{
    public function __construct(public string $title, public string $text, public string $link) {}
}
