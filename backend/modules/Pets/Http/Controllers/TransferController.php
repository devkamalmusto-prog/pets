<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pets\Application\PetAccess;
use Modules\Pets\Application\TransferPet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Pets\Domain\Transfer;
use Modules\Pets\Http\Requests\TransferRequest;
use Modules\Pets\Http\Resources\TransferResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class TransferController
{
    public function __construct(private readonly TransferPet $transfers) {}

    public function index(ListRequest $request): JsonResponse
    {
        $page = Transfer::query()
            ->whereAny(['from_user_id', 'to_user_id'], $request->user()->id)
            ->whereHas('pet')
            ->with(TransferResource::RELATIONS)
            ->orderByDesc('id')
            ->cursorPaginate($request->perPage());

        return ApiResponse::page($page, TransferResource::class);
    }

    public function store(TransferRequest $request, string $id, PetAccess $access): JsonResponse
    {
        $pet = $access->managed($request->user(), $id);
        $transfer = $this->transfers->offer($pet, $request->user(), $request->recipient(), $request->validated('message'));

        return ApiResponse::created(new TransferResource($transfer->load(TransferResource::RELATIONS)), __('pets::messages.transfer_sent'));
    }

    public function accept(Request $request, string $id): JsonResponse
    {
        $transfer = Transfer::query()->where('to_user_id', $request->user()->id)->with(['from', 'to'])->findOrFail($id);
        $pet = $this->transfers->accept($transfer);

        return ApiResponse::ok(['pet_id' => $pet->id], __('pets::messages.transfer_done', ['name' => $pet->name]));
    }

    public function decline(Request $request, string $id): JsonResponse
    {
        return $this->close(Transfer::query()->where('to_user_id', $request->user()->id)->with(['pet', 'from', 'to'])->findOrFail($id), RequestStatus::Declined);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return $this->close(Transfer::query()->where('from_user_id', $request->user()->id)->findOrFail($id), RequestStatus::Cancelled);
    }

    private function close(Transfer $transfer, RequestStatus $status): JsonResponse
    {
        $this->transfers->close($transfer, $status);

        return ApiResponse::ok(message: __('pets::messages.request_closed'));
    }
}
