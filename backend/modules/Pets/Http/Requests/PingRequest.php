<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ApiRequest;

final class PingRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            ...AddressRules::pin(required: true),
            'phone' => ['nullable', ...$this->phoneRules()],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }
}
