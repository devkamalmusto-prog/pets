<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class InviteRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['guest_code' => ['required', 'string', 'size:8', 'alpha_num:ascii'], 'accept_kinship' => ['sometimes', 'boolean']];
    }
}
