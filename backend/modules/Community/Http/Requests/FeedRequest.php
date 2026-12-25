<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Modules\Shared\Http\ListRequest;

final class FeedRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'group' => ['nullable', 'string', 'max:80'],
            'pet' => ['nullable', 'string', 'max:80'],
            'author' => ['nullable', 'string', 'max:80'],
            'organization' => ['nullable', 'string', 'max:80'],
            'species_id' => ['nullable', 'uuid'],
            'governorate_id' => ['nullable', 'uuid'],
            'following' => ['nullable', 'boolean'],
        ];
    }
}
