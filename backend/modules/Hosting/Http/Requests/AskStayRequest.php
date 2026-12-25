<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class AskStayRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'pet_id' => ['required', 'uuid'],
            'host_id' => ['nullable', 'uuid'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:'.today()->addYear()->toDateString()],
            'message' => ['nullable', 'string', 'max:500'],
            'price_per_day' => ['nullable', 'integer', 'between:0,100000000'],
            'governorate_id' => ['nullable', 'required_without:host_id', 'uuid', Rule::exists('governorates', 'id')->withoutTrashed()],
            'city_id' => ['nullable', 'uuid', Rule::exists('cities', 'id')->where('governorate_id', $this->input('governorate_id'))->withoutTrashed()],
        ];
    }
}
