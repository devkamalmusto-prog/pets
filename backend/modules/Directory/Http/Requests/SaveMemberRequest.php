<?php

declare(strict_types=1);

namespace Modules\Directory\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\WorkAbility;
use Modules\Shared\Http\ApiRequest;

/** The role of someone in the team, and what the manager lets them do. */
final class SaveMemberRequest extends ApiRequest
{
    public function rules(): array
    {
        return self::work();
    }

    /** @return array<string, list<mixed>> */
    public static function work(): array
    {
        return [
            'role' => ['required', Rule::enum(MemberRole::class)],
            'abilities' => ['nullable', 'array', 'max:'.count(WorkAbility::cases())],
            'abilities.*' => ['distinct', Rule::enum(WorkAbility::class)],
        ];
    }
}
