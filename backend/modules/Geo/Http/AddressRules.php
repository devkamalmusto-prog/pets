<?php

declare(strict_types=1);

namespace Modules\Geo\Http;

use Illuminate\Validation\Rule;

final class AddressRules
{
    /** @return array<string, mixed> */
    public static function make(?string $governorateId, bool $required = false): array
    {
        return [
            'governorate_id' => [$required ? 'required' : 'nullable', 'uuid', Rule::exists('governorates', 'id')->withoutTrashed()],
            'city_id' => ['nullable', 'uuid', Rule::exists('cities', 'id')->where('governorate_id', $governorateId)->withoutTrashed()],
            'district' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:200'],
            ...self::pin(),
        ];
    }

    /** @return array<string, mixed> */
    public static function pin(bool $required = false): array
    {
        return [
            'location' => [$required ? 'required' : 'nullable', 'array:lat,lng'],
            'location.lat' => ['required_with:location', 'numeric', 'between:-90,90'],
            'location.lng' => ['required_with:location', 'numeric', 'between:-180,180'],
        ];
    }

    /** @return array<string, mixed> */
    public static function filters(): array
    {
        return [
            'governorate_id' => ['nullable', 'uuid'],
            'city_id' => ['nullable', 'uuid'],
            'lat' => ['nullable', 'required_with:lng,km', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat,km', 'numeric', 'between:-180,180'],
            'km' => ['nullable', 'numeric', 'between:1,200'],
        ];
    }
}
