<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Clinic\Domain\Receipt;
use Modules\Shared\Http\ApiRequest;

final class TakeMoneyRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['amount' => ['required', 'integer', 'min:1'], 'method' => ['required', Rule::in(Receipt::METHODS)]];
    }
}
