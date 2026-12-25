<?php

declare(strict_types=1);

namespace Modules\Billing\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Billing\Domain\Contracts\Payable;
use Modules\Identity\Domain\User;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * What a person bought: the plan's terms on that day, and the days it covers.
 *
 * @property string $user_id
 * @property string $plan_id
 * @property int|null $pet_limit
 * @property int $months
 * @property bool $is_free
 * @property SubscriptionStatus $status
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property CarbonImmutable|null $reminded_at
 * @property-read Plan $plan
 * @property-read User $user
 */
final class Subscription extends Model implements Payable
{
    use Audited;

    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
            'status' => SubscriptionStatus::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'reminded_at' => 'immutable_datetime',
        ];
    }

    /** Renewing the same plan adds its months after the current ones. Another plan starts today. */
    public function paid(): void
    {
        $last = self::query()->running()->where('user_id', $this->user_id)->where('plan_id', $this->plan_id)->max('ends_on');
        $from = $last === null ? today()->toImmutable() : CarbonImmutable::parse($last)->addDay();

        $this->update(['status' => SubscriptionStatus::Active, 'starts_on' => $from, 'ends_on' => $from->addMonthsNoOverflow($this->months)->subDay()]);
    }

    public function refused(): void
    {
        $this->update(['status' => SubscriptionStatus::Cancelled]);
    }

    public function link(): string
    {
        return '/app/billing';
    }

    /**
     * Paid for and not over yet, including one that starts later.
     *
     * @param  Builder<Subscription>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->where('status', SubscriptionStatus::Active)->where('ends_on', '>=', today());
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
