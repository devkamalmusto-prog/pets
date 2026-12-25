<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Health\Domain\RecordKind;
use Modules\Shared\Http\ListRequest;

final class RecordFilterRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'kind' => ['nullable', Rule::enum(RecordKind::class)]];
    }
}
