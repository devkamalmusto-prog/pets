<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

final class SaveGroupRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'about' => ['nullable', 'string', 'max:500'],
            'species_id' => ['nullable', 'uuid', Rule::exists('species', 'id')->withoutTrashed()],
            'governorate_id' => ['nullable', 'uuid', Rule::exists('governorates', 'id')->withoutTrashed()],
            'cover_id' => MediaRules::one(MediaCollection::Post, $this->user()->id),
        ];
    }
}
