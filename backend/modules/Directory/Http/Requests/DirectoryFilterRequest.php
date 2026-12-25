<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Directory\Domain\OrganizationKind;
use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ListRequest;

final class DirectoryFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'kind' => ['nullable', Rule::enum(OrganizationKind::class)],
            'service_id' => ['nullable', 'uuid'],
            'specialty_id' => ['nullable', 'uuid'],
            'emergency' => ['nullable', 'boolean'],
            'open_now' => ['nullable', 'boolean'],
            'bookable' => ['nullable', 'boolean'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'sort' => ['nullable', 'in:newest,rating,nearest'],
            'page' => ['nullable', 'integer', 'between:1,100'],
            ...AddressRules::filters(),
        ];
    }
}
