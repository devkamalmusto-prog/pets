<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Requests;

use Modules\Shared\Http\ListRequest;

final class ConversationsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'place' => ['nullable', 'uuid']];
    }
}
