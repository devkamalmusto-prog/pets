<?php

declare(strict_types=1);

namespace Modules\Community\Http\Requests;

use Modules\Shared\Http\ListRequest;

final class PeopleRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'list' => ['nullable', 'in:find,suggested,followers,following'], 'page' => ['nullable', 'integer', 'between:1,50']];
    }
}
