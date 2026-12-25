<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Illuminate\Support\Facades\DB;
use Modules\Billing\Domain\Contracts\Payable;
use Modules\Billing\Domain\Payment;
use Modules\Billing\Domain\PaymentStatus;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;

/** An operation is decided once. The row lock keeps two people from confirming it together. */
final class DecidePayment
{
    public function __construct(private readonly Notify $notify) {}

    public function confirm(string $id, User $by): Payment
    {
        $payment = $this->close($id, PaymentStatus::Confirmed, $by);
        $this->tell($payment, 'confirmed', 'badge-check');

        return $payment;
    }

    public function reject(string $id, User $by, string $note): Payment
    {
        $payment = $this->close($id, PaymentStatus::Rejected, $by, $note);
        $this->tell($payment, 'rejected', 'circle-x');

        return $payment;
    }

    /** The buyer changed their mind before anyone looked at it. */
    public function cancel(string $id, User $buyer): Payment
    {
        return $this->close($id, PaymentStatus::Cancelled, $buyer);
    }

    private function close(string $id, PaymentStatus $status, User $by, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($id, $status, $by, $note): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($id);
            if ($payment->status !== PaymentStatus::Pending) {
                throw BusinessException::because('billing::errors.already_decided', 409);
            }

            $payment->update(['status' => $status, 'note' => $note, 'decided_by' => $by->id, 'decided_at' => now()]);
            if ($payment->payable instanceof Payable) {
                $status === PaymentStatus::Confirmed ? $payment->payable->paid() : $payment->payable->refused();
            }

            return $payment;
        });
    }

    private function tell(Payment $payment, string $key, string $icon): void
    {
        $this->notify->handle($payment->user, "billing::notifications.{$key}", [
            'number' => $payment->number, 'title' => $payment->title->in($payment->user->locale), 'note' => (string) $payment->note,
        ], $payment->payable?->link() ?? '/app/billing', $icon);
    }
}
