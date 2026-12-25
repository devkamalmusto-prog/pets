<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Pets\Domain\PetStatus;
use Modules\Shared\Http\ApiRequest;

final class ChangeStatusRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(PetStatus::class)->only(PetStatus::manual())]];
    }
}
