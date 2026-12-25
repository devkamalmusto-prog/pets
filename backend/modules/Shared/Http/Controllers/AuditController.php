<?php

declare(strict_types=1);

namespace Modules\Shared\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class AuditController
{
    public function __invoke(ListRequest $request): JsonResponse
    {
        $page = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
            ->when($request->input('status'), fn ($q, string $type) => $q->where('subject_type', $type))
            ->when($request->term(), fn ($q, string $term) => $q->where('users.name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('audit_logs.id')
            ->select(['audit_logs.id', 'action', 'subject_type', 'subject_id', 'changes', 'ip', 'audit_logs.created_at', 'users.name as actor'])
            ->cursorPaginate($request->perPage());

        return ApiResponse::ok(
            array_map(static function (object $row): array {
                $entry = (array) $row;

                return [...$entry, 'changes' => json_decode((string) $entry['changes'], true)];
            }, $page->items()),
            meta: ['next_cursor' => $page->nextCursor()?->encode(), 'per_page' => $page->perPage()],
        );
    }
}
