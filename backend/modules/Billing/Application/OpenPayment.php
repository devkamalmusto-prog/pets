<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Modules\Billing\Domain\Contracts\Payable;
use Modules\Billing\Domain\Contracts\Priced;
use Modules\Billing\Domain\Payment;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/** Writes one operation: what was bought, at which price and rate, and how it was paid. */
final class OpenPayment
{
    public function __construct(private readonly Prices $prices, private readonly Notify $notify) {}

    /** @param array{method_id: string, reference?: string|null, receipt_id?: string|null} $payment */
    public function handle(User $buyer, Payable&Model $for, TranslatedText $title, Priced $item, array $payment, int $quantity = 1): Payment
    {
        $price = $this->prices->of($item, $quantity);

        $opened = Payment::query()->create([
            'user_id' => $buyer->id,
            'payable_type' => $for->getMorphClass(),
            'payable_id' => $for->getKey(),
            'title' => $title,
            'list_usd' => $price['list_usd'],
            'amount_usd' => $price['usd'],
            'rate' => $this->prices->rate()?->rate,
            'amount_syp' => $price['syp'],
            'method_id' => $payment['method_id'],
            'reference' => $payment['reference'] ?? null,
            'receipt_id' => $payment['receipt_id'] ?? null,
        ])->refresh();
        $this->notify->team(Permission::ManageBilling->value, 'billing::notifications.arrived', ['person' => $buyer->name, 'number' => (string) $opened->number], "/admin/payments/{$opened->id}", 'banknote');

        return $opened;
    }
}
