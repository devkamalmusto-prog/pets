<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AnswerStayRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['approve' => ['required', 'boolean']];
    }
}
