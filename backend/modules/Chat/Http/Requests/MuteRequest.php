<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class MuteRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['muted' => ['required', 'boolean']];
    }
}
