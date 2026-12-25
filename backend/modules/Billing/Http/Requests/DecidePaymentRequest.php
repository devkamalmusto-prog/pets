<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class DecidePaymentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['confirmed', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:300'],
        ];
    }
}
