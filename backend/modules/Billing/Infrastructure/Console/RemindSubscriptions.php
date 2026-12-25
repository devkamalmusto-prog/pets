<?php

declare(strict_types=1);

namespace Modules\Billing\Infrastructure\Console;

use Illuminate\Console\Command;
use Modules\Billing\Domain\Subscription;
use Modules\Identity\Application\Notify;
use Modules\Shared\Application\Settings\Settings;

final class RemindSubscriptions extends Command
{
    protected $signature = 'billing:remind';

    protected $description = 'Tell people whose subscription ends this week and who have not renewed it';

    public function handle(Notify $notify, Settings $settings): int
    {
        Subscription::query()->running()
            ->whereNull('reminded_at')
            ->where('ends_on', '<=', today()->addDays($settings->int('billing.remind_days')))
            ->whereNotExists(fn ($later) => $later->from('subscriptions', 'later')
                ->whereColumn('later.user_id', 'subscriptions.user_id')->where('later.status', 'active')->whereNull('later.deleted_at')
                ->whereColumn('later.ends_on', '>', 'subscriptions.ends_on'))
            ->with(['user', 'plan'])
            ->lazyById(200)
            ->each(function (Subscription $subscription) use ($notify): void {
                $notify->handle($subscription->user, 'billing::notifications.ending', [
                    'plan' => $subscription->plan->name->in($subscription->user->locale), 'date' => (string) $subscription->ends_on?->toDateString(),
                ], $subscription->link(), 'calendar-clock');
                $subscription->update(['reminded_at' => now()]);
            });

        return self::SUCCESS;
    }
}
