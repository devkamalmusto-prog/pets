<?php

declare(strict_types=1);

namespace Modules\Content\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Http\ApiResponse;

/** What the admin sees first: totals, what is waiting, and the last month's growth. */
final class OverviewController
{
    private const int DAYS = 30;

    public function __invoke(PlatformCache $cache): JsonResponse
    {
        return ApiResponse::ok($cache->remember(CacheArea::Overview, app()->getLocale(), fn (): array => [
            ...$this->totals(), 'growth' => $this->growth(), 'by_governorate' => $this->byGovernorate(),
        ]));
    }

    /** @return array{totals: array<string, int>, waiting: array<string, int>} */
    private function totals(): array
    {
        $row = (array) DB::selectOne(<<<'SQL'
            SELECT (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS users,
                   (SELECT COUNT(*) FROM pets WHERE deleted_at IS NULL) AS pets,
                   (SELECT COUNT(*) FROM organizations WHERE status = 'approved' AND deleted_at IS NULL) AS organizations,
                   (SELECT COUNT(*) FROM vet_profiles WHERE status = 'approved' AND deleted_at IS NULL) AS vets,
                   (SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL) AS posts,
                   (SELECT COUNT(*) FROM practice_bookings WHERE deleted_at IS NULL) AS bookings,
                   (SELECT COUNT(*) FROM host_stays WHERE status IN ('accepted', 'returned') AND deleted_at IS NULL) AS stays,
                   (SELECT COUNT(*) FROM conversations) AS conversations,
                   (SELECT COUNT(*) FROM organizations WHERE status = 'pending' AND deleted_at IS NULL) AS waiting_organizations,
                   (SELECT COUNT(*) FROM vet_profiles WHERE status = 'pending' AND deleted_at IS NULL) AS waiting_vets,
                   (SELECT COUNT(*) FROM content_reports WHERE status = 'open' AND deleted_at IS NULL) AS open_reports,
                   (SELECT COUNT(*) FROM lost_pet_alerts WHERE status = 'active' AND deleted_at IS NULL) AS active_alerts,
                   (SELECT COUNT(*) FROM payments WHERE status = 'pending' AND deleted_at IS NULL) AS waiting_payments,
                   (SELECT COUNT(*) FROM print_orders WHERE status IN ('paid', 'printing') AND deleted_at IS NULL) AS open_orders
            SQL);

        return ['totals' => array_slice($row, 0, 8), 'waiting' => array_slice($row, 8)];
    }

    /** @return list<array{day: string, users: int, pets: int}> */
    private function growth(): array
    {
        $from = today()->subDays(self::DAYS - 1);
        [$users, $pets] = array_map(static fn (string $table) => DB::table($table)->where('created_at', '>=', $from)->whereNull('deleted_at')
            ->selectRaw('created_at::date AS day, COUNT(*) AS total')->groupBy('day')->pluck('total', 'day'), ['users', 'pets']);

        return array_map(static function (int $offset) use ($from, $users, $pets): array {
            $day = $from->addDays($offset)->toDateString();

            return ['day' => $day, 'users' => (int) ($users[$day] ?? 0), 'pets' => (int) ($pets[$day] ?? 0)];
        }, range(0, self::DAYS - 1));
    }

    /** @return list<array{name: string, total: int}> */
    private function byGovernorate(): array
    {
        $rows = DB::table('pets')->join('governorates', 'governorates.id', '=', 'pets.governorate_id')->whereNull('pets.deleted_at')
            ->selectRaw('governorates.name->>? AS name, COUNT(*) AS total', [app()->getLocale()])->groupBy('governorates.id', 'governorates.name')
            ->orderByDesc('total')->limit(14)->pluck('total', 'name');

        return array_map(static fn (string $name): array => ['name' => $name, 'total' => (int) $rows[$name]], array_map(strval(...), array_keys($rows->all())));
    }
}
