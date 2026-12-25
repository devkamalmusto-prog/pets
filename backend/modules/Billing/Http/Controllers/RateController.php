<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Billing\Domain\ExchangeRate;
use Modules\Billing\Http\Requests\SaveRateRequest;
use Modules\Billing\Http\Resources\RateResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class RateController
{
    public function index(ListRequest $request): JsonResponse
    {
        return ApiResponse::page(ExchangeRate::query()->with('author')->orderByDesc('id')->cursorPaginate($request->perPage()), RateResource::class);
    }

    public function store(SaveRateRequest $request): JsonResponse
    {
        $rate = ExchangeRate::query()->create([...$request->validated(), 'created_by' => $request->user()->id])->refresh();

        return ApiResponse::created(new RateResource($rate->load('author')), __('billing::messages.rate_saved'));
    }
}
