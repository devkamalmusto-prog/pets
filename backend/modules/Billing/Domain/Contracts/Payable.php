<?php

declare(strict_types=1);

namespace Modules\Billing\Domain\Contracts;

/** What a payment is for. It is told once, when the payment is decided. */
interface Payable
{
    public function paid(): void;

    public function refused(): void;

    /** Page where the buyer follows it up. */
    public function link(): string;
}
