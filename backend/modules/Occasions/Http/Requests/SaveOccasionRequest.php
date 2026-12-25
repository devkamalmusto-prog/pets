<?php

declare(strict_types=1);

namespace Modules\Occasions\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Geo\Http\AddressRules;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Occasions\Domain\OccasionKind;
use Modules\Shared\Http\ApiRequest;

final class SaveOccasionRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->isMethod('post');
        $isMarriage = $this->input('kind') === OccasionKind::Marriage->value;

        return [
            'host_pet_id' => [$isNew ? 'required' : 'exclude', 'uuid'],
            'kind' => [$isNew ? 'required' : 'exclude', Rule::enum(OccasionKind::class)],
            'guest_code' => [$isNew && $isMarriage ? 'required' : 'exclude', 'string', 'size:8', 'alpha_num:ascii'],
            'accept_kinship' => ['sometimes', 'boolean'],
            'title' => ['required', 'string', 'max:80'],
            'about' => ['nullable', 'string', 'max:1000'],
            'photo_id' => MediaRules::one(MediaCollection::Pet, $this->user()->getKey()),
            'starts_at' => ['required', 'date', 'after:now', 'before:'.today()->addYears(2)->toDateString()],
            'is_public' => ['sometimes', 'boolean'],
            'max_guests' => ['nullable', 'integer', 'between:1,500'],
            ...AddressRules::make($this->input('governorate_id'), required: true),
        ];
    }
}
