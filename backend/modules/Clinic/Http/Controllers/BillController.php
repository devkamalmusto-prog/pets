<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Clinic\Application\PracticeAccess;
use Modules\Clinic\Application\WriteBill;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Practice;
use Modules\Clinic\Http\Requests\SaveBillRequest;
use Modules\Clinic\Http\Requests\TakeMoneyRequest;
use Modules\Clinic\Http\Resources\BillResource;
use Modules\Directory\Domain\WorkAbility;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class BillController
{
    private const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'receipts'];

    public function __construct(private readonly PracticeAccess $access, private readonly WriteBill $write) {}

    public function index(ListRequest $request, string $practice): JsonResponse
    {
        $page = $this->desk($request, $practice)->bills()
            ->when($request->input('status') === 'owed', fn ($q) => $q->whereNull('voided_at')->whereColumn('paid', '<', 'total'))
            ->when($request->input('status') === 'paid', fn ($q) => $q->whereNull('voided_at')->whereColumn('paid', '>=', 'total'))
            ->when($request->term(), fn ($q, string $term) => ctype_digit($term) ? $q->where('number', $term) : $q->where('client_name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))
            ->with(['pet.species', 'pet.breed', 'pet.photo'])->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, BillResource::class);
    }

    public function show(Request $request, string $practice, string $bill): JsonResponse
    {
        return $this->answer($this->find($request, $practice, $bill));
    }

    public function store(SaveBillRequest $request, string $practice): JsonResponse
    {
        $desk = $this->desk($request, $practice);
        $booking = $request->filled('booking_id') ? $desk->bookings()->findOrFail($request->string('booking_id')->toString()) : null;

        return ApiResponse::created(new BillResource($this->write->open($desk, $booking, $request->bill())->load(self::RELATIONS)), __('clinic::messages.billed'));
    }

    public function update(SaveBillRequest $request, string $practice, string $bill): JsonResponse
    {
        return $this->answer($this->write->change($this->find($request, $practice, $bill), $request->bill()), __('shared::messages.updated'));
    }

    public function take(TakeMoneyRequest $request, string $practice, string $bill): JsonResponse
    {
        return $this->answer($this->write->take($this->find($request, $practice, $bill), $request->integer('amount'), $request->validated('method')), __('clinic::messages.received'));
    }

    public function void(Request $request, string $practice, string $bill): JsonResponse
    {
        return $this->answer($this->write->void($this->find($request, $practice, $bill)), __('clinic::messages.voided'));
    }

    private function desk(Request $request, string $practice): Practice
    {
        return $this->access->desk($request->user(), $practice, WorkAbility::Bills);
    }

    private function find(Request $request, string $practice, string $bill): Bill
    {
        return $this->desk($request, $practice)->bills()->findOrFail($bill);
    }

    private function answer(Bill $bill, ?string $message = null): JsonResponse
    {
        return ApiResponse::ok(new BillResource($bill->load(self::RELATIONS)), $message);
    }
}
