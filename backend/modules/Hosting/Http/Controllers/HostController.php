<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Hosting\Domain\HostProfile;
use Modules\Hosting\Http\Requests\HostFilterRequest;
use Modules\Hosting\Http\Requests\SaveHostRequest;
use Modules\Hosting\Http\Resources\HostResource;
use Modules\Media\Application\AttachMedia;
use Modules\Search\Application\SearchPlatform;
use Modules\Shared\Domain\ValueObjects\GeoPoint;
use Modules\Shared\Http\ApiResponse;

final class HostController
{
    public function index(HostFilterRequest $request, SearchPlatform $search): JsonResponse
    {
        $filters = $request->validated();
        $page = HostProfile::query()->open()->inArea($filters)->with(HostResource::RELATIONS)
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereIn('host_profiles.id', $search->idsOf('host', $term)))
            ->when($filters['species_id'] ?? null, fn (Builder $q, string $id) => $q->where(fn (Builder $any) => $any->whereJsonContains('species', $id)->orWhereJsonLength('species', 0)))
            ->when($filters['comforts'] ?? null, fn (Builder $q, array $comforts) => $q->whereJsonContains('comforts', array_values($comforts)))
            ->when($request->boolean('free'), fn (Builder $q) => $q->whereNull('price_per_day'))
            ->when($filters['rating'] ?? null, fn (Builder $q, mixed $least) => $q->where('ratings_count', '>', 0)->whereRaw('rating_sum >= ratings_count * ?', [(int) $least]))
            ->when(GeoPoint::fromArray($filters), fn (Builder $q, GeoPoint $center) => $q->withDistance($center)->within($center, (float) ($filters['km'] ?? 50)))
            ->when($filters['sort'] ?? null, fn (Builder $q, string $sort) => match ($sort) {
                'rating' => $q->orderByRaw('rating_sum::float / NULLIF(ratings_count, 0) DESC NULLS LAST'),
                'price' => $q->orderByRaw('COALESCE(price_per_day, 0)'),
                'nearest' => isset($filters['lat']) ? $q->orderBy('distance_km') : $q,
                default => $q,
            })
            ->orderByDesc('host_profiles.id')->simplePaginate($request->perPage(), page: $request->integer('page', 1));

        return ApiResponse::ok(HostResource::collection($page->items()), meta: ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()]);
    }

    public function show(string $slug): JsonResponse
    {
        return ApiResponse::ok(new HostResource(HostProfile::query()->open()->whereRelation('user', 'slug', $slug)->with(HostResource::RELATIONS)->firstOrFail()));
    }

    public function mine(Request $request): JsonResponse
    {
        $host = HostProfile::query()->where('user_id', $request->user()->id)->with(HostResource::RELATIONS)->first();

        return ApiResponse::ok($host === null ? null : new HostResource($host));
    }

    public function save(SaveHostRequest $request, AttachMedia $attach): JsonResponse
    {
        $host = DB::transaction(function () use ($request, $attach): HostProfile {
            $host = HostProfile::query()->updateOrCreate(['user_id' => $request->user()->id], $request->profile());
            $attach->handle($host, $request->validated('attachments') ?? []);

            return $host->refresh();
        });

        return ApiResponse::ok(new HostResource($host->load(HostResource::RELATIONS)), __('hosting::messages.saved'));
    }
}
