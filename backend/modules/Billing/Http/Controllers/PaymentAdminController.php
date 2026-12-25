<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Modules\Billing\Application\DecidePayment;
use Modules\Billing\Domain\Payment;
use Modules\Billing\Domain\PaymentStatus;
use Modules\Billing\Http\Requests\DecidePaymentRequest;
use Modules\Billing\Http\Resources\PaymentResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

/** The operations table of the whole platform. */
final class PaymentAdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = Payment::query()
            ->when(PaymentStatus::tryFrom((string) $request->input('status')), fn (Builder $q, PaymentStatus $status) => $q->where('status', $status))
            ->when($request->term(), fn (Builder $q, string $term) => $q->where(fn (Builder $either) => $either
                ->where('reference', 'ilike', '%'.addcslashes($term, '%_\\').'%')
                ->when(ctype_digit($term), fn (Builder $n) => $n->orWhere('number', (int) $term))
                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'ilike', '%'.addcslashes($term, '%_\\').'%'))))
            ->with(PaymentResource::RELATIONS)->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, PaymentResource::class);
    }

    public function show(string $id): JsonResponse
    {
        return ApiResponse::ok(new PaymentResource(Payment::query()->with(PaymentResource::RELATIONS)->findOrFail($id)));
    }

    public function decide(DecidePaymentRequest $request, string $id, DecidePayment $decide): JsonResponse
    {
        $payment = $request->validated('decision') === 'confirmed'
            ? $decide->confirm($id, $request->user())
            : $decide->reject($id, $request->user(), $request->validated('note'));

        return ApiResponse::ok(new PaymentResource($payment->load(PaymentResource::RELATIONS)), __('billing::messages.'.$payment->status->value));
    }
}
