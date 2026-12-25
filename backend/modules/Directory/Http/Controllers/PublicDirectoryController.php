<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Directory\Application\FindProfiles;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Http\Requests\DirectoryFilterRequest;
use Modules\Directory\Http\Resources\MemberResource;
use Modules\Directory\Http\Resources\OrganizationResource;
use Modules\Directory\Http\Resources\VetResource;
use Modules\Shared\Http\ApiResponse;

final class PublicDirectoryController
{
    public function organizations(DirectoryFilterRequest $request, FindProfiles $find): JsonResponse
    {
        return $this->page($request, $find->organizations($request->validated(), $request->term())->with(OrganizationResource::RELATIONS), OrganizationResource::class);
    }

    public function organization(string $slug): JsonResponse
    {
        $organization = Organization::query()->approved()->where('slug', $slug)->with(OrganizationResource::RELATIONS)->firstOrFail();
        $team = $organization->members()->whereNotNull('accepted_at')->with('user.avatar')->limit(50)->get();

        return ApiResponse::ok([...(new OrganizationResource($organization))->resolve(), 'team' => MemberResource::collection($team)]);
    }

    public function vets(DirectoryFilterRequest $request, FindProfiles $find): JsonResponse
    {
        return $this->page($request, $find->vets($request->validated(), $request->term())->with(VetResource::RELATIONS), VetResource::class);
    }

    public function vet(string $slug): JsonResponse
    {
        return ApiResponse::ok(new VetResource(VetProfile::query()->approved()->where('slug', $slug)->with(VetResource::RELATIONS)->firstOrFail()));
    }

    /**
     * Distance order has no stable cursor, so these lists use plain pages and never count all rows.
     *
     * @template T of Organization|VetProfile
     *
     * @param  Builder<T>  $query
     * @param  class-string<JsonResource>  $resource
     */
    private function page(DirectoryFilterRequest $request, Builder $query, string $resource): JsonResponse
    {
        $page = $query->simplePaginate($request->perPage(), page: $request->integer('page', 1));

        return ApiResponse::ok($resource::collection($page->items()), meta: ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()]);
    }
}
