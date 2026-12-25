<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class HandleReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['removed', 'dismissed'])]];
    }
}
