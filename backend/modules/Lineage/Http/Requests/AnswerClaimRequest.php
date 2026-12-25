<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AnswerClaimRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['approve' => ['required', 'boolean']];
    }
}
