<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rules\Password;
use Modules\Shared\Http\ApiRequest;

final class RegisterRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'login' => LoginRules::free(),
            'password' => ['required', 'string', 'max:72', Password::defaults()],
        ];
    }
}
