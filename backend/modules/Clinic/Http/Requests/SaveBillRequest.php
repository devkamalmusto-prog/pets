<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SaveBillRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'booking_id' => ['nullable', 'uuid'],
            'client_name' => ['required', 'string', 'max:80'],
            'lines' => ['required', 'array', 'between:1,30'],
            'lines.*.title' => ['required', 'string', 'max:120'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,999'],
            'lines.*.price' => ['required', 'integer', 'between:0,1000000000'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, mixed> */
    public function bill(): array
    {
        return [...$this->safe()->except('booking_id'), 'discount' => $this->integer('discount')];
    }
}
