<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Carbon\CarbonImmutable;

/**
 * For every model with price_usd, offer_usd and offer_ends_on columns.
 *
 * @property float $price_usd
 * @property float|null $offer_usd
 * @property CarbonImmutable|null $offer_ends_on
 */
trait HasOffer
{
    protected function initializeHasOffer(): void
    {
        $this->mergeCasts(['price_usd' => 'float', 'offer_usd' => 'float', 'offer_ends_on' => 'immutable_date']);
    }

    public function listPrice(): float
    {
        return $this->price_usd;
    }

    public function price(): float
    {
        return $this->offer_usd !== null && $this->offerIsOpen() ? $this->offer_usd : $this->price_usd;
    }

    public function offerEndsOn(): ?CarbonImmutable
    {
        return $this->price() < $this->price_usd ? $this->offer_ends_on : null;
    }

    private function offerIsOpen(): bool
    {
        return $this->offer_ends_on === null || $this->offer_ends_on->gte(today());
    }
}
