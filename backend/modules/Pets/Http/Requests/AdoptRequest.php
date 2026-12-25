<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AdoptRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['message' => ['required', 'string', 'min:10', 'max:1000']];
    }
}
