<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Illuminate\Support\Facades\DB;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Booking;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Domain\Receipt;
use Modules\Identity\Application\Notify;
use Modules\Shared\Domain\BusinessException;

/** Bills and the money taken for them. A bill that money was paid on never changes its lines. */
final class WriteBill
{
    public function __construct(private readonly Notify $notify) {}

    /** @param array<string, mixed> $fields */
    public function open(Practice $practice, ?Booking $booking, array $fields): Bill
    {
        $bill = DB::transaction(function () use ($practice, $booking, $fields): Bill {
            Practice::query()->whereKey($practice->id)->lockForUpdate()->first(['id']);

            return $practice->bills()->create([
                ...$fields,
                ...$this->sum($fields),
                'number' => 1 + (int) $practice->bills()->withTrashed()->max('number'),
                'booking_id' => $booking?->id,
                'pet_id' => $booking?->pet_id,
                'client_id' => $booking?->client_id,
                'issued_on' => today(),
            ])->refresh();
        });
        if ($bill->client !== null) {
            $this->notify->handle($bill->client, 'clinic::notifications.billed', ['place' => $practice->name(), 'number' => $bill->number], "/app/bills/{$bill->id}", 'receipt');
        }

        return $bill;
    }

    /** @param array<string, mixed> $fields */
    public function change(Bill $bill, array $fields): Bill
    {
        if ($bill->paid > 0 || $bill->voided_at !== null) {
            throw BusinessException::because('clinic::errors.bill_closed', 409);
        }
        $bill->update([...$fields, ...$this->sum($fields)]);

        return $bill;
    }

    public function take(Bill $bill, int $amount, string $method): Bill
    {
        DB::transaction(function () use ($bill, $amount, $method): void {
            $fresh = Bill::query()->lockForUpdate()->findOrFail($bill->id);
            if ($fresh->voided_at !== null || $amount > $fresh->total - $fresh->paid) {
                throw BusinessException::because('clinic::errors.too_much', field: 'amount');
            }
            Receipt::query()->create(['bill_id' => $bill->id, 'amount' => $amount, 'method' => $method, 'received_on' => today()]);
            $fresh->increment('paid', $amount);
        });

        return $bill->refresh();
    }

    public function void(Bill $bill): Bill
    {
        if ($bill->paid > 0 || $bill->voided_at !== null) {
            throw BusinessException::because('clinic::errors.bill_closed', 409);
        }
        $bill->update(['voided_at' => now()]);

        return $bill;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{discount: int, total: int}
     */
    private function sum(array $fields): array
    {
        $sum = array_sum(array_map(static fn (array $line): int => $line['quantity'] * $line['price'], $fields['lines']));
        $discount = min((int) ($fields['discount'] ?? 0), $sum);

        return ['discount' => $discount, 'total' => $sum - $discount];
    }
}
