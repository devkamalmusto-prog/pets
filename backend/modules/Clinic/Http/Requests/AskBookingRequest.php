<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AskBookingRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'practice_id' => ['required', 'uuid'],
            'pet_id' => ['required', 'uuid'],
            'offer_id' => ['nullable', 'uuid'],
            'vet_profile_id' => ['nullable', 'uuid'],
            'starts_at' => ['required', 'date', 'after:now'],
            'shares_file' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
