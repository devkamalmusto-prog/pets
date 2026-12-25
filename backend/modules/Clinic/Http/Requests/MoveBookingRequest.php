<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class MoveBookingRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['starts_at' => ['required', 'date', 'after:now'], 'vet_profile_id' => ['nullable', 'uuid']];
    }
}
