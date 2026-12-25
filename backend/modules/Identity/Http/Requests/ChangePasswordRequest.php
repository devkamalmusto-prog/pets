<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rules\Password;
use Modules\Shared\Http\ApiRequest;

final class ChangePasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'string', 'max:72', 'different:current_password', Password::defaults()],
        ];
    }
}
