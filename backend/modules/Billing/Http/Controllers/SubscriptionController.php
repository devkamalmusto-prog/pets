<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Billing\Application\Allowance;
use Modules\Billing\Application\DecidePayment;
use Modules\Billing\Application\Prices;
use Modules\Billing\Application\Subscribe;
use Modules\Billing\Domain\Payment;
use Modules\Billing\Domain\PaymentStatus;
use Modules\Billing\Domain\Plan;
use Modules\Billing\Domain\Subscription;
use Modules\Billing\Http\Requests\SubscribeRequest;
use Modules\Billing\Http\Resources\PaymentResource;
use Modules\Billing\Http\Resources\PlanResource;
use Modules\Billing\Http\Resources\SubscriptionResource;
use Modules\Shared\Http\ApiResponse;
use Modules\Shared\Http\ListRequest;

final class SubscriptionController
{
    /** The offers shown to visitors, on the landing page and when signing up. */
    public function plans(Prices $prices): JsonResponse
    {
        return ApiResponse::ok(PlanResource::collection(Plan::query()->onSale()->limit(24)->get()), meta: ['rate' => $prices->rate()?->rate]);
    }

    public function show(Request $request, Allowance $allowance): JsonResponse
    {
        $user = $request->user();
        $current = $allowance->current($user);

        return ApiResponse::ok([
            'current' => $current ? new SubscriptionResource($current) : null,
            // A renewal is already counted, even before its first day.
            'paid_until' => Subscription::query()->running()->where('user_id', $user->id)->max('ends_on'),
            'waiting' => ($waiting = Payment::query()->where('user_id', $user->id)->where('status', PaymentStatus::Pending)->where('payable_type', 'subscription')->with('method')->first())
                ? new PaymentResource($waiting) : null,
        ]);
    }

    public function store(SubscribeRequest $request, Subscribe $subscribe): JsonResponse
    {
        $plan = Plan::query()->onSale()->whereKey($request->validated('plan_id'))->firstOrFail();
        $payment = $subscribe->handle($request->user(), $plan, $request->payment());

        return ApiResponse::created(new PaymentResource($payment->load('method')), __('billing::messages.sent'));
    }

    public function payments(ListRequest $request): JsonResponse
    {
        $page = Payment::query()->where('user_id', $request->user()->id)
            ->when(PaymentStatus::tryFrom((string) $request->input('status')), fn ($q, PaymentStatus $status) => $q->where('status', $status))
            ->with('method')->orderByDesc('id')->cursorPaginate($request->perPage());

        return ApiResponse::page($page, PaymentResource::class);
    }

    public function cancel(Request $request, string $id, DecidePayment $decide): JsonResponse
    {
        $mine = Payment::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $payment = $decide->cancel($mine->id, $request->user());

        return ApiResponse::ok(new PaymentResource($payment->load('method')), __('billing::messages.cancelled'));
    }
}
