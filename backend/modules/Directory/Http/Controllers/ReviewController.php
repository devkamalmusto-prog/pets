<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Directory\Application\ReviewProfile;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Http\Requests\ReviewRequest;
use Modules\Directory\Http\Resources\ManagedOrganizationResource;
use Modules\Directory\Http\Resources\ManagedVetResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** Admin review of organizations and vets: one queue shape, one decision. */
final class ReviewController
{
    /** @var array<string, array{class-string<Organization|VetProfile>, class-string<ManagedOrganizationResource|ManagedVetResource>}> */
    private const array TYPES = [
        'organizations' => [Organization::class, ManagedOrganizationResource::class],
        'vets' => [VetProfile::class, ManagedVetResource::class],
    ];

    public function index(ListRequest $request, string $type): JsonResponse
    {
        [$model, $resource] = self::TYPES[$type];

        $page = $model::query()
            ->with($resource::RELATIONS)
            ->when(ReviewStatus::tryFrom((string) $request->input('status')), fn (Builder $q, ReviewStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->where('slug', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, $resource);
    }

    public function show(string $type, string $id): JsonResponse
    {
        [$model, $resource] = self::TYPES[$type];

        return ApiResponse::ok(new $resource($model::query()->with($resource::RELATIONS)->findOrFail($id)));
    }

    public function review(ReviewRequest $request, string $type, string $id, ReviewProfile $review): JsonResponse
    {
        [$model, $resource] = self::TYPES[$type];
        $profile = $model::query()->findOrFail($id);
        $review->handle($profile, ReviewStatus::from($request->validated('decision')), $request->validated('note'));

        return ApiResponse::ok(new $resource($profile->load($resource::RELATIONS)), __('directory::messages.reviewed'));
    }
}
