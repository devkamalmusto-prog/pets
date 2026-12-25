<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class VerifyRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'digits:6']];
    }
}
