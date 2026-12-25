<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Contracts;

/** Something people write and others may report. Moderation reads it and takes it down without knowing what it is. */
interface Reportable
{
    public function reportedText(): ?string;

    public function isSeenBy(string $userId): bool;

    /** What the team does when the report is right. */
    public function takeDown(): void;
}
