<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Modules\Shared\Http\ApiRequest;

/** The password proves that the person at the keyboard owns the account. */
final class ContactRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'login' => LoginRules::free(),
            'password' => ['required', 'current_password:sanctum'],
        ];
    }
}
