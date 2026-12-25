<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ApiRequest;

final class SaveBranchRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', ...$this->phoneRules()],
            'is_main' => ['sometimes', 'boolean'],
            ...WorkingHoursRules::for('working_hours'),
            ...AddressRules::make($this->input('governorate_id'), required: true),
        ];
    }
}
