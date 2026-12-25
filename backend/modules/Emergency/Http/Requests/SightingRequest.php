<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Requests;

use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SightingRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            ...AddressRules::pin(required: true),
            'seen_at' => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subMonths(6)->toDateString()],
            'phone' => ['nullable', ...$this->phoneRules()],
            'note' => ['nullable', 'string', 'max:300'],
            ...MediaRules::many('attachments', MediaCollection::Sighting, $this->user('sanctum')?->getKey(), 3),
        ];
    }
}
