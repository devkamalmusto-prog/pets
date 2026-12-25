<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SignInRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['login' => LoginRules::format(), 'password' => ['required', 'string', 'max:72']];
    }
}
