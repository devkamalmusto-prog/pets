<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Pets\Domain\Gender;
use Modules\Shared\Http\ApiRequest;

final class LitterRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'born_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.today()->subYears(40)->toDateString()],
            'mating_id' => ['nullable', 'uuid'],
            'sire_code' => ['nullable', 'string', 'size:8', 'alpha_num:ascii'],
            'newborns' => ['required', 'array', 'between:1,20'],
            'newborns.*.name' => ['required', 'string', 'max:40'],
            'newborns.*.gender' => ['nullable', Rule::enum(Gender::class)],
            'accept_kinship' => ['sometimes', 'boolean'],
        ];
    }
}
