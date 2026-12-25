<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Pets\Application\PetAccess;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;
use Modules\Tags\Application\OrderPrint;
use Modules\Tags\Domain\PrintOrder;
use Modules\Tags\Domain\PrintProduct;
use Modules\Tags\Http\Requests\OrderPrintRequest;
use Modules\Tags\Http\Resources\OrderResource;
use Modules\Tags\Http\Resources\ProductResource;

final class OrderController
{
    public function products(): JsonResponse
    {
        return ApiResponse::ok(ProductResource::collection(PrintProduct::query()->onSale()->limit(30)->get()));
    }

    public function index(ListRequest $request): JsonResponse
    {
        $page = PrintOrder::query()->where('user_id', $request->user()->id)->with(OrderResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, OrderResource::class);
    }

    public function store(OrderPrintRequest $request, PetAccess $access, OrderPrint $order): JsonResponse
    {
        $placed = $order->handle(
            $request->user(),
            $access->managed($request->user(), $request->validated('pet_id')),
            PrintProduct::query()->onSale()->whereKey($request->validated('product_id'))->firstOrFail(),
            $request->validated('design_id'),
            $request->delivery(),
            $request->payment(),
        );

        return ApiResponse::created(new OrderResource($placed->load(OrderResource::RELATIONS)), __('tags::messages.ordered'));
    }
}
