<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AnswerGuestRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['approve' => ['required', 'boolean']];
    }
}
