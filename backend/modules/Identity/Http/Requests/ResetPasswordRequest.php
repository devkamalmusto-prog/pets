<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rules\Password;
use Modules\Shared\Http\ApiRequest;

final class ResetPasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'login' => LoginRules::format(),
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'max:72', Password::defaults()],
        ];
    }
}
