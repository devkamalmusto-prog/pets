<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Hosting\Domain\HostProfile;
use Modules\Shared\Http\ListRequest;

final class HostFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'species_id' => ['nullable', 'uuid'],
            'comforts' => ['nullable', 'array'],
            'comforts.*' => [Rule::in(HostProfile::COMFORTS)],
            'free' => ['nullable', 'boolean'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'sort' => ['nullable', 'in:newest,rating,nearest,price'],
            'page' => ['nullable', 'integer', 'between:1,100'],
            ...AddressRules::filters(),
        ];
    }
}
