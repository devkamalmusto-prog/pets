<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class VerifyAgeRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'is_birth_estimated' => ['sometimes', 'boolean'],
        ];
    }
}
