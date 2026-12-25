<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;
use Modules\Tags\Domain\OrderStatus;

final class AdvanceOrderRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking' => ['nullable', 'string', 'max:120'],
        ];
    }
}
