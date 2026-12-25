<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ListRequest;

final class PetFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'species_id' => ['nullable', 'uuid'],
            'breed_id' => ['nullable', 'uuid'],
            'gender' => ['nullable', 'string', 'max:10'],
            'age' => ['nullable', 'in:young,adult,senior'],
            'photos' => ['nullable', 'boolean'],
            'seeks_mate' => ['nullable', 'boolean'],
            'organization_id' => ['nullable', 'uuid'],
            'owner' => ['nullable', 'string', 'max:80'],
            'organization' => ['nullable', 'string', 'max:80'],
            ...AddressRules::filters(),
        ];
    }
}
