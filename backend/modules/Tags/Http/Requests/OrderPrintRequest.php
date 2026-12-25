<?php

declare(strict_types=1);

namespace Modules\Tags\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Billing\Http\PaymentRules;
use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ApiRequest;

final class OrderPrintRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            'pet_id' => ['required', 'uuid'],
            'design_id' => ['nullable', 'uuid', Rule::exists('qr_designs', 'id')->where('pet_id', $this->input('pet_id'))->withoutTrashed()],
            'product_id' => ['required', 'uuid', Rule::exists('print_products', 'id')->where('is_active', true)->withoutTrashed()],
            'quantity' => ['required', 'integer', 'between:1,20'],
            'receiver' => ['required', 'string', 'max:80'],
            'phone' => ['required', ...$this->phoneRules()],
            ...AddressRules::make($this->input('governorate_id'), required: true),
            'address' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:300'],
            ...PaymentRules::make($this->input('method_id'), $this->user()->getKey()),
        ];
    }

    /** @return array<string, mixed> */
    public function delivery(): array
    {
        return Arr::except($this->fields(), ['pet_id', 'design_id', 'product_id', ...PaymentRules::FIELDS]);
    }

    /** @return array{method_id: string, reference?: string|null, receipt_id?: string|null} */
    public function payment(): array
    {
        /** @var array{method_id: string, reference?: string|null, receipt_id?: string|null} */
        return Arr::only($this->validated(), PaymentRules::FIELDS);
    }
}
