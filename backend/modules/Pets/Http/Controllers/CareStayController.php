<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pets\Application\CloseCareStays;
use Modules\Pets\Application\OpenCareStay;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Http\Requests\CareStayRequest;
use Modules\Pets\Http\Resources\CareStayResource;
use Modules\Shared\Http\ApiResponse;

final class CareStayController
{
    public function __construct(private readonly PetAccess $access) {}

    public function index(Request $request, string $id): JsonResponse
    {
        return ApiResponse::ok(CareStayResource::collection($this->access->managed($request->user(), $id)->careStays()->limit(30)->get()));
    }

    public function store(CareStayRequest $request, string $id, OpenCareStay $open): JsonResponse
    {
        $stay = $open->handle($this->access->managed($request->user(), $id), $request->validated());

        return ApiResponse::created(new CareStayResource($stay), __('pets::messages.care_started'));
    }

    public function close(Request $request, string $id, string $stay, CloseCareStays $close): JsonResponse
    {
        $close->one($this->access->managed($request->user(), $id)->careStays()->whereNull('closed_at')->findOrFail($stay));

        return ApiResponse::ok(message: __('pets::messages.care_closed'));
    }
}
