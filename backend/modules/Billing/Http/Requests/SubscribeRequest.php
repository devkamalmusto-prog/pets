<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Billing\Http\PaymentRules;
use Modules\Shared\Http\ApiRequest;

final class SubscribeRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'uuid', Rule::exists('plans', 'id')->where('is_active', true)->withoutTrashed()],
            ...PaymentRules::make($this->input('method_id'), $this->user()->getKey()),
        ];
    }

    /** @return array{method_id: string, reference?: string|null, receipt_id?: string|null} */
    public function payment(): array
    {
        /** @var array{method_id: string, reference?: string|null, receipt_id?: string|null} */
        return Arr::only($this->validated(), PaymentRules::FIELDS);
    }
}
