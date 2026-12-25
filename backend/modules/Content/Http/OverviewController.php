<?php

declare(strict_types=1);

namespace Modules\Content\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Http\ApiResponse;

/** What the admin sees first: totals, what is waiting, and the last month's growth. */
final class OverviewController
{
    private const int DAYS = 30;

    public function __invoke(): JsonResponse
    {
        $row = (array) DB::selectOne(<<<'SQL'
            SELECT (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) AS users,
                   (SELECT COUNT(*) FROM pets WHERE deleted_at IS NULL) AS pets,
                   (SELECT COUNT(*) FROM organizations WHERE status = 'approved' AND deleted_at IS NULL) AS organizations,
                   (SELECT COUNT(*) FROM vet_profiles WHERE status = 'approved' AND deleted_at IS NULL) AS vets,
                   (SELECT COUNT(*) FROM posts WHERE deleted_at IS NULL) AS posts,
                   (SELECT COUNT(*) FROM organizations WHERE status = 'pending' AND deleted_at IS NULL) AS waiting_organizations,
                   (SELECT COUNT(*) FROM vet_profiles WHERE status = 'pending' AND deleted_at IS NULL) AS waiting_vets,
                   (SELECT COUNT(*) FROM content_reports WHERE status = 'open' AND deleted_at IS NULL) AS open_reports,
                   (SELECT COUNT(*) FROM lost_pet_alerts WHERE status = 'active' AND deleted_at IS NULL) AS active_alerts
            SQL);

        return ApiResponse::ok([
            'totals' => array_slice($row, 0, 5),
            'waiting' => array_slice($row, 5),
            'growth' => DB::select(<<<'SQL'
                SELECT d::date AS day,
                       (SELECT COUNT(*) FROM users WHERE created_at >= d AND created_at < d + interval '1 day' AND deleted_at IS NULL) AS users,
                       (SELECT COUNT(*) FROM pets WHERE created_at >= d AND created_at < d + interval '1 day' AND deleted_at IS NULL) AS pets
                FROM generate_series(current_date - ?::int, current_date, interval '1 day') AS d ORDER BY d
                SQL, [self::DAYS - 1]),
            'by_governorate' => DB::table('pets')->join('governorates', 'governorates.id', '=', 'pets.governorate_id')->whereNull('pets.deleted_at')
                ->selectRaw('governorates.name->>? AS name, COUNT(*) AS total', [app()->getLocale()])->groupBy('governorates.id', 'governorates.name')
                ->orderByDesc('total')->limit(14)->get(),
        ]);
    }
}
