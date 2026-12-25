<?php

declare(strict_types=1);

namespace Modules\Ratings\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class RateRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['stars' => ['required', 'integer', 'between:1,5'], 'words' => ['nullable', 'string', 'max:600']];
    }
}
