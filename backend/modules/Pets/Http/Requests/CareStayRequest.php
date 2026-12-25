<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class CareStayRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('caretaker_phone');
    }

    public function rules(): array
    {
        return [
            'caretaker_name' => ['required', 'string', 'max:80'],
            'caretaker_phone' => ['nullable', ...$this->phoneRules()],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:'.today()->addYear()->toDateString()],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
