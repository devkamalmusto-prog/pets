<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Illuminate\Support\Facades\DB;
use Modules\Billing\Domain\Payment;
use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Billing\Domain\SubscriptionStatus;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;

final class Subscribe
{
    public function __construct(private readonly OpenPayment $open) {}

    /** @param array{method_id: string, reference?: string|null, receipt_id?: string|null} $payment */
    public function handle(User $user, Plan $plan, array $payment): Payment
    {
        if ($plan->isFree()) {
            throw BusinessException::because('billing::errors.free_plan', 409);
        }

        return DB::transaction(function () use ($user, $plan, $payment): Payment {
            User::query()->whereKey($user->id)->lockForUpdate()->value('id');
            if (Subscription::query()->where('user_id', $user->id)->where('status', SubscriptionStatus::Pending)->exists()) {
                throw BusinessException::because('billing::errors.payment_waiting', 409);
            }

            return $this->open->handle($user, $this->draft($user, $plan), $plan->name, $plan, $payment);
        });
    }

    private function draft(User $user, Plan $plan): Subscription
    {
        return Subscription::query()->create(['user_id' => $user->id, 'plan_id' => $plan->id, 'pet_limit' => $plan->pet_limit, 'months' => $plan->months])->refresh();
    }
}
