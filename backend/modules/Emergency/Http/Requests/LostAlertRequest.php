<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Shared\Http\ApiRequest;

final class LostAlertRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'last_seen_at' => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subYear()->toDateString()],
            'notes' => ['nullable', 'string', 'max:500'],
            'reward' => ['nullable', 'string', 'max:120'],
            ...AddressRules::make($this->input('governorate_id'), required: true),
            ...AddressRules::pin(required: true),
        ];
    }
}
