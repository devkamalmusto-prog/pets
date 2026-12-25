<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Pets\Domain\Gender;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Http\ApiRequest;

final class SavePetRequest extends ApiRequest
{
    private const int CHIP_DIGITS = 15;

    protected function prepareForValidation(): void
    {
        if (is_string($chip = $this->input('microchip_number'))) {
            $this->merge(['microchip_number' => preg_replace('/\D/', '', $chip) ?: null]);
        }
    }

    public function rules(): array
    {
        $pet = $this->route('id') ? Pet::query()->managedBy($this->user())->whereKey($this->route('id'))->firstOrFail() : null;
        $must = $pet === null ? ['required'] : ['sometimes', 'required'];
        $speciesId = $this->input('species_id', $pet?->species_id);

        return [
            'name' => [...$must, 'string', 'max:40'],
            'species_id' => [...$must, 'uuid', Rule::exists('species', 'id')->withoutTrashed()],
            'breed_id' => ['nullable', 'uuid', Rule::exists('breeds', 'id')->where('species_id', $speciesId)->withoutTrashed()],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            // A date confirmed by a vet is closed to everyone else.
            'birth_date' => $pet?->is_age_verified ? ['prohibited'] : ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'is_birth_estimated' => ['sometimes', 'boolean'],
            'microchip_number' => ['nullable', 'digits:'.self::CHIP_DIGITS, Rule::unique('pets', 'microchip_number')->withoutTrashed()->ignore($pet?->id)],
            'passport_number' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:60'],
            'coat_type' => ['nullable', 'string', 'max:60'],
            'weight_kg' => ['nullable', 'numeric', 'between:0.01,1500'],
            'blood_type' => ['nullable', 'string', 'max:20'],
            'is_neutered' => ['nullable', 'boolean'],
            'distinctive_marks' => ['nullable', 'string', 'max:500'],
            'temperament' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'chronic_conditions' => ['nullable', 'string', 'max:500'],
            'dietary_notes' => ['nullable', 'string', 'max:1000'],
            'emergency_instructions' => ['nullable', 'string', 'max:1000'],
            'photo_id' => MediaRules::one(MediaCollection::Pet, $this->user()->getKey(), $pet?->photo_id),
            'is_public' => ['sometimes', 'boolean'],
            'seeks_mate' => ['sometimes', 'boolean'],
            'organization_id' => [$pet === null ? 'nullable' : 'prohibited', 'uuid'],
            ...AddressRules::make($this->input('governorate_id', $pet?->governorate_id)),
        ];
    }
}
