<?php

declare(strict_types=1);

namespace Modules\Identity\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Modules\Identity\Domain\Login;

/** Rules of the single "email or phone" field. */
final class LoginRules
{
    /** @return list<mixed> */
    public static function format(): array
    {
        return ['required', 'string', 'max:160', function (string $attribute, mixed $value, Closure $fail): void {
            if (! Login::parse((string) $value)->isValid()) {
                $fail('identity::errors.login_format')->translate();
            }
        }];
    }

    /** @return list<mixed> */
    public static function free(?string $exceptUserId = null): array
    {
        return [...self::format(), 'bail', function (string $attribute, mixed $value, Closure $fail) use ($exceptUserId): void {
            $login = Login::parse((string) $value);
            $rule = Rule::unique('users', $login->column)->withoutTrashed()->ignore($exceptUserId);

            if (validator(['v' => $login->value], ['v' => [$rule]])->fails()) {
                $fail('identity::errors.login_taken')->translate();
            }
        }];
    }
}
