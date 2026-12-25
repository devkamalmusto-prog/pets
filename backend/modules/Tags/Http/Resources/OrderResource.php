<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Billing\Http\Resources\PaymentResource;
use Modules\Geo\Http\AddressResource;
use Modules\Pets\Http\Resources\PetSummaryResource;
use Modules\Tags\Domain\PrintOrder;

/** @property PrintOrder $resource */
final class OrderResource extends JsonResource
{
    public const array RELATIONS = ['pet.species', 'pet.breed', 'pet.photo', 'pet.qr', 'product', 'payment.method', 'governorate', 'city', ...PrintOrder::PICTURES];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $order = $this->resource;

        return [
            'id' => $order->id,
            'status' => $order->status,
            'next_status' => $order->status->next(),
            'pet' => new PetSummaryResource($order->pet),
            'code_url' => $order->pet->qr->url(),
            'product' => ['id' => $order->product_id, 'name' => (string) $order->product->name, 'icon' => $order->product->icon],
            'look' => new LookResource($order),
            'quantity' => $order->quantity,
            'receiver' => $order->receiver,
            'phone' => $order->phone,
            'address' => new AddressResource($order),
            'notes' => $order->notes,
            'tracking' => $order->tracking,
            'payment' => $order->payment ? new PaymentResource($order->payment) : null,
            'created_at' => $order->created_at,
        ];
    }
}
