<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SaveMedicineRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'dose' => ['nullable', 'string', 'max:120'],
            'times_per_day' => ['required', 'integer', 'between:1,12'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:'.today()->subYear()->toDateString(), 'before:'.today()->addYear()->toDateString()],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'after_or_equal:today'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ];
    }
}
