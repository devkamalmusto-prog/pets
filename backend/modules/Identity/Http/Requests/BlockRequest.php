<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class BlockRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['person_id' => ['required', 'uuid', Rule::exists('users', 'id')->withoutTrashed()]];
    }
}
