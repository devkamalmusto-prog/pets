<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class UpdateProfileRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone', 'emergency_contact_phone');
    }

    public function rules(): array
    {
        $user = $this->user();
        // The confirmed login stays; the other one may be added or changed.
        $unique = fn (string $column) => Rule::unique('users', $column)->withoutTrashed()->ignore($user->id);

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'email' => ['sometimes', $user->phone ? 'nullable' : 'required', 'email', 'max:160', $unique('email')],
            'phone' => ['sometimes', $user->email ? 'nullable' : 'required', ...$this->phoneRules(), $unique('phone')],
            'bio' => ['nullable', 'string', 'max:300'],
            'avatar_id' => MediaRules::one(MediaCollection::Avatar, $user->id),
            'emergency_contact_name' => ['nullable', 'string', 'max:80'],
            'emergency_contact_phone' => ['nullable', ...$this->phoneRules()],
            'locale' => ['sometimes', Rule::in(config('app.supported_locales'))],
            ...AddressRules::make($this->input('governorate_id', $user->governorate_id)),
        ];
    }
}
