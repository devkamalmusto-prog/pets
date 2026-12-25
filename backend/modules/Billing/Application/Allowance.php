<?php

declare(strict_types=1);

namespace Modules\Billing\Application;

use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Billing\Domain\SubscriptionStatus;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\BusinessException;

/**
 * Decides what an account may add. Reading, the public card and lost reports never pass through here:
 * a pet stays safe whether its owner has paid or not.
 */
final class Allowance
{
    /** The running subscription with the most room. The free plan starts by itself the first time it is needed. */
    public function current(User $user): ?Subscription
    {
        $running = Subscription::query()->running()->where('user_id', $user->id)->where('starts_on', '<=', today())
            ->with('plan')->orderByRaw('pet_limit DESC NULLS FIRST')->orderByDesc('ends_on')->first();

        return $running ?? $this->startFree($user);
    }

    public function ensureActive(User $user): ?Subscription
    {
        $subscription = $this->current($user);
        if ($subscription === null && Plan::query()->onSale()->exists()) {
            throw BusinessException::because('billing::errors.subscription_ended', 402);
        }

        return $subscription;
    }

    /** @param int $pets how many pets the account would have afterwards */
    public function ensureRoomFor(User $user, int $pets): void
    {
        $limit = $this->ensureActive($user)?->pet_limit;
        if ($limit !== null && $pets > $limit) {
            throw BusinessException::because('billing::errors.plan_full', 402, meta: ['limit' => $limit]);
        }
    }

    private function startFree(User $user): ?Subscription
    {
        $plan = Plan::query()->onSale()->where('price_usd', 0)->first();
        if ($plan === null || Subscription::query()->where('user_id', $user->id)->where('is_free', true)->exists()) {
            return null;
        }

        return Subscription::query()->createOrFirst(['user_id' => $user->id, 'is_free' => true], [
            'plan_id' => $plan->id,
            'pet_limit' => $plan->pet_limit,
            'months' => $plan->months,
            'status' => SubscriptionStatus::Active,
            'starts_on' => today(),
            'ends_on' => today()->toImmutable()->addMonthsNoOverflow($plan->months)->subDay(),
        ])->load('plan');
    }
}
