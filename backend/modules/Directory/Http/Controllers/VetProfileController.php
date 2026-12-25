<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Directory\Domain\VetProfile;
use Modules\Directory\Http\Requests\SaveVetProfileRequest;
use Modules\Directory\Http\Resources\ManagedVetResource;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\Permission;
use Modules\Shared\Application\SlugGenerator;
use Modules\Shared\Http\ApiResponse;

final class VetProfileController
{
    public function show(Request $request): JsonResponse
    {
        $profile = VetProfile::query()->where('user_id', $request->user()->id)->with(ManagedVetResource::RELATIONS)->first();

        return ApiResponse::ok($profile ? new ManagedVetResource($profile) : null);
    }

    /** A changed licence goes back to review; other edits do not. */
    public function save(SaveVetProfileRequest $request, SlugGenerator $slugs, Notify $notify): JsonResponse
    {
        $user = $request->user();
        $profile = VetProfile::query()->firstOrNew(['user_id' => $user->id]);
        $isNew = ! $profile->exists;
        $profile->fill($request->fields());

        if ($isNew) {
            $profile->slug = $slugs->for(VetProfile::class, $user->name);
        }
        if ($isNew || $profile->isDirty(['license_number', 'license_id'])) {
            $profile->status = ReviewStatus::Pending;
        }
        $toReview = $profile->isDirty('status') || $isNew;
        $profile->save();
        if ($toReview) {
            $notify->team(Permission::ReviewDirectory->value, 'directory::notifications.to_review', ['name' => $user->name], "/admin/reviews/vets/{$profile->id}", 'stethoscope');
        }

        return ApiResponse::ok(
            new ManagedVetResource($profile->refresh()->load(ManagedVetResource::RELATIONS)),
            __($profile->isApproved() ? 'shared::messages.updated' : 'directory::messages.submitted'),
            status: $isNew ? 201 : 200,
        );
    }
}
