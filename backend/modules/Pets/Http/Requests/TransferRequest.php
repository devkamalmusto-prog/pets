<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Identity\Domain\Login;
use Modules\Identity\Domain\User;
use Modules\Identity\Http\Requests\LoginRules;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Http\ApiRequest;

final class TransferRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['login' => LoginRules::format(), 'message' => ['nullable', 'string', 'max:500']];
    }

    public function recipient(): User
    {
        $login = Login::parse($this->validated('login'));

        return User::query()->where($login->column, $login->value)->first()
            ?? throw BusinessException::because('pets::errors.no_account', field: 'login');
    }
}
