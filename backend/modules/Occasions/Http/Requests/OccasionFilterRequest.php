<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Shared\Http\ListRequest;

final class OccasionFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'kind' => ['nullable', Rule::enum(OccasionKind::class)],
            'pet_id' => ['nullable', 'uuid'],
            'species_id' => ['nullable', 'uuid'],
            ...AddressRules::filters(),
        ];
    }
}
