<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;
use Modules\Tags\Application\OrderPrint;
use Modules\Tags\Domain\OrderStatus;
use Modules\Tags\Domain\PrintOrder;
use Modules\Tags\Http\Requests\AdvanceOrderRequest;
use Modules\Tags\Http\Resources\OrderResource;

final class OrderAdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = PrintOrder::query()
            ->when(OrderStatus::tryFrom((string) $request->input('status')), fn (Builder $q, OrderStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->whereAny(['receiver', 'phone', 'tracking'], 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->with(OrderResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, OrderResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return ApiResponse::ok(new OrderResource(PrintOrder::query()->with(OrderResource::RELATIONS)->findOrFail($id)));
    }

    public function advance(AdvanceOrderRequest $request, string $id, OrderPrint $order): JsonResponse
    {
        $moved = $order->advance($id, OrderStatus::from($request->validated('status')), $request->validated('tracking'));

        return ApiResponse::ok(new OrderResource($moved->load(OrderResource::RELATIONS)), __('shared::messages.updated'));
    }
}
