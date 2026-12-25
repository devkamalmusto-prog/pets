<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

use Modules\Shared\Http\ApiRequest;

/** With a person, with a place, or from a place to one of its clients. */
final class OpenChatRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'person_id' => ['nullable', 'required_without:organization_id', 'uuid'],
            'organization_id' => ['nullable', 'uuid'],
            'as_place' => ['nullable', 'boolean'],
        ];
    }
}
