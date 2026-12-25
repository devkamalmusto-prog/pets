<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Pets\Application\CloseCareStays;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Domain\PetStatus;
use Modules\Pets\Http\Requests\CareStayRequest;
use Modules\Pets\Http\Resources\CareStayResource;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiResponse;

final class CareStayController
{
    public function __construct(private readonly PetAccess $access) {}

    public function index(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(CareStayResource::collection($this->access->managed($request->user(), $id)->careStays()->limit(30)->get()));
    }

    public function store(CareStayRequest $request, string $id): JsonResponse
    {
        $pet = $this->access->managed($request->user(), $id);
        $fields = $request->validated();

        $overlaps = $pet->careStays()->whereNull('closed_at')->where('starts_on', '<=', $fields['ends_on'])->where('ends_on', '>=', $fields['starts_on'])->exists();
        if ($overlaps) {
            throw BusinessException::because('pets::errors.care_overlap', field: 'starts_on');
        }

        $stay = $pet->careStays()->create([...$fields, 'token' => Str::random(32)])->refresh();
        if ($stay->isOpen() && $pet->status === PetStatus::Active) {
            $pet->update(['status' => PetStatus::InCare]);
        }

        return ApiResponse::created(new CareStayResource($stay), __('pets::messages.care_started'));
    }

    public function close(Request $request, string $id, string $stay, CloseCareStays $close): JsonResponse
    {
        $close->one($this->access->managed($request->user(), $id)->careStays()->whereNull('closed_at')->findOrFail($stay));

        return ApiResponse::ok(message: __('pets::messages.care_closed'));
    }
}
