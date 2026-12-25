<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Health\Domain\RecordKind;
use Modules\Shared\Http\ApiRequest;

final class SaveOfferRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['required', Rule::enum(RecordKind::class)],
            'minutes' => ['required', 'integer', 'between:5,480'],
            'price_syp' => ['nullable', 'integer', 'between:0,1000000000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
