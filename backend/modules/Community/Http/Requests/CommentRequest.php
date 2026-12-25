<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class CommentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:600'],
            'parent_id' => ['nullable', 'uuid', Rule::exists('post_comments', 'id')->where('post_id', $this->route('id'))->whereNull('parent_id')->withoutTrashed()],
        ];
    }
}
