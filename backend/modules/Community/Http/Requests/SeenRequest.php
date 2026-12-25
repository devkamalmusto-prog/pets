<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class SeenRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['ids' => ['required', 'array', 'between:1,50'], 'ids.*' => ['uuid', 'distinct']];
    }
}
