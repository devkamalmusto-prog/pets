<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Directory\Domain\ReviewStatus;
use Modules\Shared\Http\ApiRequest;

final class ReviewRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::enum(ReviewStatus::class)->except(ReviewStatus::Pending)],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:300'],
        ];
    }
}
