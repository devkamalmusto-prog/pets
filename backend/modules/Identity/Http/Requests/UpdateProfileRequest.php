<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class UpdateProfileRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('emergency_contact_phone');
    }

    public function fields(): array
    {
        $fields = parent::fields();
        if (isset($fields['preferences'])) {
            $fields['settings'] = [...$this->user()->settings ?? [], ...Arr::pull($fields, 'preferences')];
        }

        return $fields;
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'bio' => ['nullable', 'string', 'max:300'],
            'avatar_id' => MediaRules::one(MediaCollection::Avatar, $user->id),
            'emergency_contact_name' => ['nullable', 'string', 'max:80'],
            'emergency_contact_phone' => ['nullable', ...$this->phoneRules()],
            'preferences' => ['sometimes', 'array:mail,messages'],
            'preferences.*' => ['boolean'],
            'locale' => ['sometimes', Rule::in(config('app.supported_locales'))],
            ...AddressRules::make($this->input('governorate_id', $user->governorate_id)),
        ];
    }
}
