<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class LinkChildRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['child_code' => ['required', 'string', 'size:8', 'alpha_num:ascii']];
    }
}
