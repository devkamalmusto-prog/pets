<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Clinic\Domain\BookingStatus;
use Modules\Shared\Http\ApiRequest;

final class StepBookingRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(BookingStatus::class)->except([BookingStatus::Requested])], 'reply' => ['nullable', 'string', 'max:300']];
    }
}
