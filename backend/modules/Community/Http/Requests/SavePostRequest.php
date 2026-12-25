<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Modules\Community\Domain\Visibility;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Http\ApiRequest;

final class SavePostRequest extends ApiRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'visibility' => ['sometimes', Rule::enum(Visibility::class)],
            'group_id' => [$creating ? 'nullable' : 'prohibited', 'uuid', Rule::exists('group_members', 'group_id')->where('user_id', $this->user()->id)],
            'organization_id' => [$creating ? 'nullable' : 'prohibited', 'uuid'],
            'pet_ids' => ['nullable', 'array', 'max:'.app(Settings::class)->int('community.pets_per_post'), function (string $attribute, mixed $ids, Closure $fail): void {
                $ids = array_filter((array) $ids, is_string(...));
                if (Pet::query()->managedBy($this->user())->whereKey($ids)->count() !== count($ids)) {
                    $fail('community::errors.not_your_pet')->translate();
                }
            }],
            'pet_ids.*' => ['uuid', 'distinct'],
            ...MediaRules::many('attachments', MediaCollection::Post, $this->user()->id, app(Settings::class)->int('community.photos_per_post')),
        ];
    }
}
