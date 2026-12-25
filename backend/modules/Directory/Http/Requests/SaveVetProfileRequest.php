<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SaveVetProfileRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        return [
            'specialty_id' => ['nullable', 'uuid', Rule::exists('specialties', 'id')->withoutTrashed()],
            'license_number' => ['required', 'string', 'max:60'],
            'license_id' => MediaRules::one(MediaCollection::License, $this->user()->getKey()),
            'about' => ['nullable', 'string', 'max:1500'],
            'phone' => ['nullable', ...$this->phoneRules()],
            'experience_years' => ['nullable', 'integer', 'between:0,60'],
            ...AddressRules::make($this->input('governorate_id'), required: true),
        ];
    }
}
