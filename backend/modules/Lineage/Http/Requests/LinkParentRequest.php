<?php

declare(strict_types=1);

namespace Modules\Lineage\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Lineage\Domain\ParentRole;
use Modules\Shared\Http\ApiRequest;

final class LinkParentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(ParentRole::class)], 'parent_code' => ['required', 'string', 'size:8', 'alpha_num:ascii']];
    }
}
