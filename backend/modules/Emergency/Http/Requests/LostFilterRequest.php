<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ListRequest;

final class LostFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'species_id' => ['nullable', 'uuid'], ...AddressRules::filters()];
    }
}
