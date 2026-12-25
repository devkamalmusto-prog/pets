<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Health\Domain\AppointmentStatus;
use Modules\Shared\Http\ApiRequest;

final class CloseAppointmentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(AppointmentStatus::class)->except(AppointmentStatus::Scheduled)]];
    }
}
