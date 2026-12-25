<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\OrganizationKind;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SaveOrganizationRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone', 'whatsapp');
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $needsLicense = OrganizationKind::tryFrom((string) $this->input('kind'))?->needsLicense() ?? false;
        $uploader = $this->user()->getKey();
        $kept = $creating ? null : Organization::query()->whereKey($this->route('id'))->first(['license_id', 'logo_id', 'cover_id']);

        return [
            'kind' => [$creating ? 'required' : 'prohibited', Rule::enum(OrganizationKind::class)],
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'min:2', 'max:120'],
            'about' => ['nullable', 'string', 'max:1500'],
            'phone' => [$creating ? 'required' : 'sometimes', ...$this->phoneRules()],
            'whatsapp' => ['nullable', ...$this->phoneRules()],
            'email' => ['nullable', 'email', 'max:160'],
            'website' => ['nullable', 'url:http,https', 'max:200'],
            'license_number' => [$creating && $needsLicense ? 'required' : 'nullable', 'string', 'max:60'],
            'license_id' => MediaRules::one(MediaCollection::License, $uploader, $kept?->license_id),
            'logo_id' => MediaRules::one(MediaCollection::Organization, $uploader, $kept?->logo_id),
            'cover_id' => MediaRules::one(MediaCollection::Organization, $uploader, $kept?->cover_id),
            'services' => ['nullable', 'array', 'max:20'],
            'services.*' => ['uuid', 'distinct', Rule::exists('services', 'id')->withoutTrashed()],
            'is_emergency' => ['sometimes', 'boolean'],
            ...($creating ? AddressRules::make($this->input('governorate_id'), required: true) : []),
        ];
    }
}
