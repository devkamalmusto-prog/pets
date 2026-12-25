<?php

declare(strict_types=1);

namespace Modules\Search\Http;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ListRequest;

final class SearchRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'type' => ['nullable', 'string', 'max:20'],
            'species_id' => ['nullable', 'uuid'],
            'verified' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'between:1,50'],
            ...AddressRules::filters(),
        ];
    }
}
