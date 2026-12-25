<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SaveDoctorRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'clinic_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', ...$this->phoneRules()],
            'is_primary' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
