<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Directory\Application\CreateOrganization;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\Member;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Http\Requests\SaveOrganizationRequest;
use Modules\Directory\Http\Resources\ManagedOrganizationResource;
use Modules\Directory\Http\Resources\MemberResource;
use Modules\Shared\Http\ApiResponse;

final class OrganizationController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    /** Places the person works at, and invitations waiting for an answer. */
    public function index(Request $request): JsonResponse
    {
        $memberships = Member::query()->where('user_id', $request->user()->id)->whereHas('organization')->with('organization')->orderByDesc('id')->get();

        return ApiResponse::ok(MemberResource::collection($memberships));
    }

    public function store(SaveOrganizationRequest $request, CreateOrganization $create): JsonResponse
    {
        $organization = $create->handle($request->user(), $request->fields());

        return ApiResponse::created($this->resource($organization), __('directory::messages.submitted'));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok($this->resource($this->access->managed($request->user(), $id)));
    }

    public function update(SaveOrganizationRequest $request, string $id): JsonResponse
    {
        $organization = $this->access->managed($request->user(), $id);
        $organization->update($request->fields());

        return ApiResponse::ok($this->resource($organization), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->access->managed($request->user(), $id)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    private function resource(Organization $organization): ManagedOrganizationResource
    {
        return new ManagedOrganizationResource($organization->load(ManagedOrganizationResource::RELATIONS));
    }
}
