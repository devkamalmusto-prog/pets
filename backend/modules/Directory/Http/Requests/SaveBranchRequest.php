<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ApiRequest;

final class SaveBranchRequest extends ApiRequest
{
    private const array DAYS = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        $hours = [];
        foreach (self::DAYS as $day) {
            $hours["working_hours.{$day}"] = ['nullable', 'array:open,close'];
            $hours["working_hours.{$day}.open"] = ["required_with:working_hours.{$day}", 'date_format:H:i'];
            $hours["working_hours.{$day}.close"] = ["required_with:working_hours.{$day}", 'date_format:H:i'];
        }

        return [
            'name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', ...$this->phoneRules()],
            'is_main' => ['sometimes', 'boolean'],
            'working_hours' => ['nullable', 'array:'.implode(',', self::DAYS)],
            ...$hours,
            ...AddressRules::make($this->input('governorate_id'), required: true),
        ];
    }
}
