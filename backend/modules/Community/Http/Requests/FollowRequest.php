<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class FollowRequest extends ApiRequest
{
    public const array TARGETS = ['user', 'pet', 'organization', 'vet'];

    public function rules(): array
    {
        return ['type' => ['required', Rule::in(self::TARGETS)], 'id' => ['required', 'uuid']];
    }
}
