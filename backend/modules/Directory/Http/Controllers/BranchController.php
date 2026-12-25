<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\Branch;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Http\Requests\SaveBranchRequest;
use Modules\Directory\Http\Resources\BranchResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

final class BranchController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function store(SaveBranchRequest $request, string $id): JsonResponse
    {
        $organization = $this->access->managed($request->user(), $id);

        return ApiResponse::created($this->save($organization, new Branch, $request->fields()), __('shared::messages.created'));
    }

    public function update(SaveBranchRequest $request, string $id, string $branch): JsonResponse
    {
        $organization = $this->access->managed($request->user(), $id);

        return ApiResponse::ok($this->save($organization, $organization->branches()->findOrFail($branch), $request->fields()), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $id, string $branch): JsonResponse
    {
        $record = $this->access->managed($request->user(), $id)->branches()->findOrFail($branch);

        if ($record->is_main) {
            throw BusinessException::because('directory::errors.main_branch', 409);
        }
        $record->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    /**
     * An organization has exactly one main branch.
     *
     * @param  array<string, mixed>  $fields
     */
    private function save(Organization $organization, Branch $branch, array $fields): BranchResource
    {
        DB::transaction(function () use ($organization, $branch, $fields): void {
            if ($fields['is_main'] ?? false) {
                $organization->branches()->whereKeyNot($branch->getKey())->update(['is_main' => false]);
            } else {
                unset($fields['is_main']);
            }
            $branch->fill([...$fields, 'organization_id' => $organization->id])->save();
            $organization->touch(); // The search row carries the main branch's area.
        });

        return new BranchResource($branch->refresh()->load(['governorate', 'city']));
    }
}
