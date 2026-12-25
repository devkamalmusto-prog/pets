<?php

declare(strict_types=1);

namespace Modules\Tags\Application;

use Illuminate\Support\Facades\DB;
use Modules\Billing\Application\OpenPayment;
use Modules\Identity\Application\Notify;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\OrderStatus;
use Modules\Tags\Domain\PrintOrder;
use Modules\Tags\Domain\PrintProduct;
use Modules\Tags\Domain\QrDesign;

final class OrderPrint
{
    private const array ICONS = ['printing' => 'printer', 'shipped' => 'truck', 'delivered' => 'package-check'];

    public function __construct(private readonly OpenPayment $open, private readonly Notify $notify) {}

    /**
     * @param  array<string, mixed>  $delivery
     * @param  array{method_id: string, reference?: string|null, receipt_id?: string|null}  $payment
     */
    public function handle(User $buyer, Pet $pet, PrintProduct $product, ?string $designId, array $delivery, array $payment): PrintOrder
    {
        $design = $designId === null ? null : QrDesign::query()->where('pet_id', $pet->id)->findOrFail($designId);

        return DB::transaction(function () use ($buyer, $pet, $product, $design, $delivery, $payment): PrintOrder {
            // The product decides the outline; the owner's colours and dots stay.
            $order = PrintOrder::query()->create([
                ...$delivery, 'user_id' => $buyer->id, 'pet_id' => $pet->id, 'product_id' => $product->id,
                'look' => [...$design->look ?? Look::DEFAULT, 'shape' => $product->shape], 'picture_id' => $design?->picture_id, 'backdrop_id' => $design?->backdrop_id,
            ])->refresh();
            $this->open->handle($buyer, $order, $product->name, $product, $payment, $order->quantity);

            return $order;
        });
    }

    public function advance(string $orderId, OrderStatus $to, ?string $tracking): PrintOrder
    {
        $order = DB::transaction(function () use ($orderId, $to, $tracking): PrintOrder {
            $order = PrintOrder::query()->lockForUpdate()->findOrFail($orderId);
            if ($order->status->next() !== $to) {
                throw BusinessException::because('tags::errors.wrong_step', 409);
            }
            $order->update(['status' => $to, 'tracking' => $tracking ?? $order->tracking]);

            return $order;
        });
        $this->notify->handle($order->user, "tags::notifications.{$to->value}", ['pet' => $order->pet->name], $order->link(), self::ICONS[$to->value] ?? 'package');

        return $order;
    }
}
