<?php

declare(strict_types=1);

namespace Modules\Ratings\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class ReplyRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['reply' => ['required', 'string', 'max:600']];
    }
}
