<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Lineage\Domain\RelativeKind;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Pets\Domain\Gender;
use Modules\Shared\Http\ApiRequest;

final class SaveRelativeRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->isMethod('post');
        $isAncestor = $this->input('kind') === RelativeKind::Ancestor->value;
        $place = ['regex:/^[sd]{1,4}$/', Rule::unique('written_relatives', 'place')->where('pet_id', $this->route('id'))->withoutTrashed()];

        return [
            'kind' => [$isNew ? 'required' : 'exclude', Rule::enum(RelativeKind::class)],
            'place' => $isNew && $isAncestor ? ['bail', 'required', ...$place] : ['exclude'],
            'name' => ['required', 'string', 'max:60'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'breed_id' => ['nullable', 'uuid', Rule::exists('breeds', 'id')->withoutTrashed()],
            'photo_id' => MediaRules::one(MediaCollection::Pet, $this->user()->getKey()),
            'birth_year' => ['nullable', 'integer', 'between:1950,'.today()->year],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }
}
