<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Clinic\Domain\Bill;
use Modules\Clinic\Domain\Receipt;
use Modules\Pets\Http\Resources\PetSummaryResource;

/** @property Bill $resource */
final class BillResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $bill = $this->resource;

        return [
            'id' => $bill->id,
            'number' => $bill->number,
            'practice_id' => $bill->practice_id,
            'practice' => new PracticeResource($this->whenLoaded('practice')),
            'booking_id' => $bill->booking_id,
            'pet' => new PetSummaryResource($this->whenLoaded('pet')),
            'client_name' => $bill->client_name,
            'lines' => $bill->lines,
            'discount' => $bill->discount,
            'total' => $bill->total,
            'paid' => $bill->paid,
            'state' => $bill->state(),
            'issued_on' => $bill->issued_on->toDateString(),
            'notes' => $bill->notes,
            'receipts' => $this->whenLoaded('receipts', fn () => $bill->receipts->map(fn (Receipt $receipt): array => [
                'id' => $receipt->id, 'amount' => $receipt->amount, 'method' => $receipt->method, 'received_on' => $receipt->received_on->toDateString(),
            ])),
        ];
    }
}
