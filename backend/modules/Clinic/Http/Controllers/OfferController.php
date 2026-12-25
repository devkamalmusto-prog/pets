<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Requests\SaveOfferRequest;
use Modules\Clinic\Http\Resources\OfferResource;
use Modules\Directory\Domain\WorkAbility;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class OfferController
{
    public function __construct(private readonly PracticeAccess $access) {}

    public function index(ListRequest $request, string $practice): JsonResponse
    {
        $offers = $this->access->desk($request->user(), $practice, WorkAbility::Desk)->offers()
            ->when($request->trashed(), fn ($q) => $q->onlyTrashed())->orderBy('id')->limit(100)->get();

        return ApiResponse::ok(OfferResource::collection($offers));
    }

    public function show(Request $request, string $practice, string $offer): JsonResponse
    {
        return ApiResponse::ok(new OfferResource($this->desk($request, $practice)->offers()->findOrFail($offer)));
    }

    public function store(SaveOfferRequest $request, string $practice): JsonResponse
    {
        return ApiResponse::created(new OfferResource($this->desk($request, $practice)->offers()->create($request->validated())), __('shared::messages.created'));
    }

    public function update(SaveOfferRequest $request, string $practice, string $offer): JsonResponse
    {
        $row = $this->desk($request, $practice)->offers()->findOrFail($offer);
        $row->update($request->validated());

        return ApiResponse::ok(new OfferResource($row), __('shared::messages.updated'));
    }

    public function destroy(Request $request, string $practice, string $offer): JsonResponse
    {
        $this->desk($request, $practice)->offers()->findOrFail($offer)->delete();

        return ApiResponse::ok(message: __('shared::messages.deleted'));
    }

    public function restore(Request $request, string $practice, string $offer): JsonResponse
    {
        $this->desk($request, $practice)->offers()->onlyTrashed()->findOrFail($offer)->restore();

        return ApiResponse::ok(message: __('shared::messages.restored'));
    }

    private function desk(Request $request, string $practice): Practice
    {
        return $this->access->desk($request->user(), $practice, WorkAbility::Settings);
    }
}
