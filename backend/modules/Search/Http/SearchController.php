<?php

declare(strict_types=1);

namespace Modules\Search\Http;

use Illuminate\Http\JsonResponse;
use Modules\Search\Application\SearchPlatform;
use Modules\Shared\Http\ApiResponse;

final class SearchController
{
    public function __invoke(SearchRequest $request, SearchPlatform $search): JsonResponse
    {
        $page = $request->integer('page', 1);
        $filters = $request->validated();
        $results = $search->page((string) $request->term(), $filters, $page, $request->perPage());

        return ApiResponse::ok(SearchResultResource::collection($results->take($request->perPage())), meta: [
            'page' => $page,
            'has_more' => $results->count() > $request->perPage(),
            // The counts do not change from page to page, so only the first page pays for them.
            'counts' => $page === 1 ? (object) $search->counts((string) $request->term(), $filters) : null,
        ]);
    }
}
