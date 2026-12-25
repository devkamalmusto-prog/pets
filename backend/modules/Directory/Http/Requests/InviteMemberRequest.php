<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Directory\Domain\MemberRole;
use Modules\Identity\Http\Requests\LoginRules;
use Modules\Shared\Http\ApiRequest;

final class InviteMemberRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['login' => LoginRules::format(), 'role' => ['required', Rule::enum(MemberRole::class)]];
    }
}
