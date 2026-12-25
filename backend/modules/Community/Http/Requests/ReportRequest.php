<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Community\Domain\Report;
use Modules\Shared\Http\ApiRequest;

final class ReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Report::SUBJECTS)],
            'id' => ['required', 'uuid'],
            'reason' => ['required', Rule::in(Report::REASONS)],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }
}
