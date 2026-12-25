<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Identity\Domain\UserStatus;
use Modules\Shared\Http\ApiRequest;

final class UpdateUserAccessRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'role_id' => ['sometimes', 'required', 'uuid', Rule::exists('roles', 'id')->withoutTrashed()],
            'status' => ['sometimes', 'required', Rule::enum(UserStatus::class)],
        ];
    }
}
