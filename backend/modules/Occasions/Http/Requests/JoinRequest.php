<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class JoinRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['pet_id' => ['required', 'uuid']];
    }
}
