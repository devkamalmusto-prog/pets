<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Health\Domain\RecordKind;
use Modules\Shared\Http\ApiRequest;

final class SaveAppointmentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(RecordKind::class)],
            'title' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date', 'after:now', 'before:'.today()->addYears(3)->toDateString()],
            'doctor_id' => ['nullable', 'uuid', Rule::exists('pet_doctors', 'id')->where('pet_id', $this->route('id'))->withoutTrashed()],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
