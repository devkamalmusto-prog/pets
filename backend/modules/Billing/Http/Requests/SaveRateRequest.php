<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SaveRateRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'rate' => ['required', 'numeric', 'decimal:0,4', 'between:0.0001,9999999'],
            'round_to' => ['required', 'integer', 'between:1,10000'],
        ];
    }
}
