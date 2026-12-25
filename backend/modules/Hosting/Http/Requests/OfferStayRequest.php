<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class OfferStayRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['message' => ['nullable', 'string', 'max:500'], 'price_per_day' => ['nullable', 'integer', 'between:0,100000000']];
    }
}
