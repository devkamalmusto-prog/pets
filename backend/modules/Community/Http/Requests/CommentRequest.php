<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class CommentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:600']];
    }
}
