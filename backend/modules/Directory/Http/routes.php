<?php

use Illuminate\Support\Facades\Route;
use Modules\Directory\Http\Controllers\BranchController;
use Modules\Directory\Http\Controllers\MemberController;
use Modules\Directory\Http\Controllers\OrganizationController;
use Modules\Directory\Http\Controllers\PublicDirectoryController;
use Modules\Directory\Http\Controllers\ReviewController;
use Modules\Directory\Http\Controllers\VetProfileController;

Route::prefix('public')->controller(PublicDirectoryController::class)->group(function (): void {
    Route::get('organizations', 'organizations');
    Route::get('organizations/{slug}', 'organization');
    Route::get('vets', 'vets');
    Route::get('vets/{slug}', 'vet');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me/vet-profile', [VetProfileController::class, 'show']);
    Route::put('me/vet-profile', [VetProfileController::class, 'save'])->middleware('account.verified');

    Route::prefix('org')->whereUuid(['id', 'branch', 'member'])->group(function (): void {
        Route::get('/', [OrganizationController::class, 'index']);
        Route::post('/', [OrganizationController::class, 'store'])->middleware('account.verified');
        Route::get('{id}', [OrganizationController::class, 'show']);
        Route::patch('{id}', [OrganizationController::class, 'update']);
        Route::delete('{id}', [OrganizationController::class, 'destroy']);
        Route::post('{id}/branches', [BranchController::class, 'store']);
        Route::put('{id}/branches/{branch}', [BranchController::class, 'update']);
        Route::delete('{id}/branches/{branch}', [BranchController::class, 'destroy']);
        Route::get('{id}/members', [MemberController::class, 'index']);
        Route::post('{id}/members', [MemberController::class, 'store']);
        Route::put('{id}/members/{member}', [MemberController::class, 'update']);
        Route::post('members/{member}/accept', [MemberController::class, 'accept']);
        Route::delete('members/{member}', [MemberController::class, 'destroy']);
    });

    Route::prefix('admin/reviews')->middleware('can:directory.review')->whereIn('type', ['organizations', 'vets'])->group(function (): void {
        Route::get('{type}', [ReviewController::class, 'index']);
        Route::get('{type}/{id}', [ReviewController::class, 'show'])->whereUuid('id');
        Route::post('{type}/{id}', [ReviewController::class, 'review'])->whereUuid('id');
    });
});
