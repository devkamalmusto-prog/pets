<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class TimesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'days' => ['nullable', 'integer', 'between:1,14'],
            'offer_id' => ['nullable', 'uuid'],
            'vet_profile_id' => ['nullable', 'uuid'],
        ];
    }
}
