<?php

declare(strict_types=1);

namespace Modules\Emergency\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Emergency\Domain\AlertStatus;
use Modules\Shared\Http\ApiRequest;

final class ResolveRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['outcome' => ['required', Rule::enum(AlertStatus::class)->except(AlertStatus::Active)]];
    }
}
