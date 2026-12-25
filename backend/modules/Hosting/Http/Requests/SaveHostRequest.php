<?php

declare(strict_types=1);

namespace Modules\Hosting\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Hosting\Domain\HostProfile;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SaveHostRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'is_open' => ['required', 'boolean'],
            'about' => ['nullable', 'string', 'max:1000'],
            'species' => ['nullable', 'array', 'max:30'],
            'species.*' => ['uuid', 'distinct', Rule::exists('species', 'id')->withoutTrashed()],
            'comforts' => ['nullable', 'array'],
            'comforts.*' => ['distinct', Rule::in(HostProfile::COMFORTS)],
            'max_pets' => ['required', 'integer', 'between:1,30'],
            'price_per_day' => ['nullable', 'integer', 'between:0,100000000'],
            ...AddressRules::make($this->input('governorate_id'), required: true),
            ...MediaRules::many('attachments', MediaCollection::Host, $this->user()->getKey(), max: 8),
        ];
    }

    /** @return array<string, mixed> */
    public function profile(): array
    {
        return [...$this->safe()->except('attachments'), 'species' => $this->validated('species') ?? [], 'comforts' => $this->validated('comforts') ?? [], 'price_per_day' => $this->integer('price_per_day') ?: null];
    }
}
