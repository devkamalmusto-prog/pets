<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Modules\Billing\Domain\Contracts\Priced;
use Modules\Billing\Domain\ExchangeRate;

/** Turns a dollar price into what the buyer sees: both currencies, the old price and the saving. */
final class Prices
{
    private ?ExchangeRate $rate = null;

    private bool $loaded = false;

    /** The latest rate, read once per request. */
    public function rate(): ?ExchangeRate
    {
        if (! $this->loaded) {
            $this->rate = ExchangeRate::query()->orderByDesc('id')->first();
            $this->loaded = true;
        }

        return $this->rate;
    }

    /** @return array{list_usd: float, usd: float, list_syp: float|null, syp: float|null, saving: int, offer_ends_on: string|null} */
    public function of(Priced $item, int $quantity = 1): array
    {
        $list = round($item->listPrice() * $quantity, 2);
        $asked = round($item->price() * $quantity, 2);

        return [
            'list_usd' => $list,
            'usd' => $asked,
            'list_syp' => $this->rate()?->inPounds($list),
            'syp' => $this->rate()?->inPounds($asked),
            'saving' => $list > 0 ? (int) round((1 - $asked / $list) * 100) : 0,
            'offer_ends_on' => $item->offerEndsOn()?->toDateString(),
        ];
    }
}
