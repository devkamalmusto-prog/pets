<?php

declare(strict_types=1);

namespace Modules\Clinic\Application;

use Carbon\CarbonImmutable;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Domain\Receipt;

/** One month at a desk in numbers, worked out by the database. */
final class MonthReport
{
    /** @return array<string, mixed> */
    public function of(Practice $practice, CarbonImmutable $month): array
    {
        [$from, $to] = [$month->startOfMonth(), $month->endOfMonth()];
        $bookings = $practice->bookings()->whereBetween('starts_at', [$from, $to]);
        $bills = $practice->bills()->whereNull('voided_at')->whereBetween('issued_on', [$from, $to]);
        $bySelf = fn () => Receipt::query()->whereIn('bill_id', Bill::query()->where('practice_id', $practice->id)->select('id'))->whereBetween('received_on', [$from, $to]);

        return [
            'month' => $from->format('Y-m'),
            'bookings' => (clone $bookings)->toBase()->selectRaw('status, count(*) AS n')->groupBy('status')->pluck('n', 'status'),
            'clients' => (clone $bookings)->whereNotNull('client_id')->distinct()->count('client_id'),
            'billed' => (int) (clone $bills)->sum('total'),
            'received' => (int) $bySelf()->sum('amount'),
            'owed' => (int) (clone $bills)->selectRaw('COALESCE(SUM(total - paid), 0) AS owed')->value('owed'),
            'by_method' => $bySelf()->toBase()->selectRaw('method, SUM(amount)::bigint AS n')->groupBy('method')->pluck('n', 'method'),
            'by_day' => $bySelf()->toBase()->selectRaw('received_on::text AS day, SUM(amount)::bigint AS n')->groupBy('received_on')->orderBy('received_on')->pluck('n', 'day'),
            'top' => (clone $bookings)->toBase()->selectRaw('title, count(*) AS n')->groupBy('title')->orderByDesc('n')->limit(5)->get(),
        ];
    }
}
