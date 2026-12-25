<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Domain\Payment;
use Modules\Media\Http\MediaResource;

/** @property Payment $resource */
final class PaymentResource extends JsonResource
{
    /** What the admin table also shows. */
    public const array RELATIONS = ['method', 'user', 'receipt'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $payment = $this->resource;

        return [
            'id' => $payment->id,
            'number' => $payment->number,
            'kind' => $payment->payable_type,
            'title' => (string) $payment->title,
            'list_usd' => $payment->list_usd,
            'amount_usd' => $payment->amount_usd,
            'amount_syp' => $payment->amount_syp,
            'rate' => $payment->rate,
            'method' => (string) $payment->method->name,
            'reference' => $payment->reference,
            'status' => $payment->status,
            'note' => $payment->note,
            'created_at' => $payment->created_at,
            'decided_at' => $payment->decided_at,
            'receipt' => $this->whenLoaded('receipt', fn () => MediaResource::of($payment->receipt)),
            'buyer' => $this->whenLoaded('user', fn () => ['name' => $payment->user->name, 'email' => $payment->user->email, 'phone' => $payment->user->phone]),
        ];
    }
}
