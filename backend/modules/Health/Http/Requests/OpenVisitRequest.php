<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class OpenVisitRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'size:8', 'alpha_num:ascii'], 'pin' => ['required', 'digits:6']];
    }
}
