<?php

declare(strict_types=1);

namespace Modules\Health\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Health\Domain\RecordKind;
use Modules\Media\Domain\MediaCollection;
use Modules\Media\Http\MediaRules;
use Modules\Shared\Http\ApiRequest;

/** The same form for owners and vets. Only a vet's route accepts a correction. */
final class SaveRecordRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('doctor_phone');
    }

    public function rules(): array
    {
        $isVet = $this->is('api/v1/vet/*');
        $isWeight = $this->input('kind') === RecordKind::Weight->value;

        return [
            'kind' => ['required', Rule::enum(RecordKind::class)],
            'title' => ['required', 'string', 'max:120'],
            'protocol_id' => ['nullable', 'uuid', Rule::exists('vaccination_protocols', 'id')->withoutTrashed()],
            'recorded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1950-01-01'],
            'next_due_on' => ['nullable', 'date_format:Y-m-d', 'after:recorded_on'],
            'visit_reason' => ['nullable', 'string', 'max:300'],
            'symptoms' => ['nullable', 'string', 'max:1000'],
            'diagnosis' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'advice' => ['nullable', 'string', 'max:1000'],
            'prescriptions' => ['nullable', 'array', 'max:15'],
            'prescriptions.*.name' => ['required', 'string', 'max:120'],
            'prescriptions.*.dose' => ['nullable', 'string', 'max:120'],
            'prescriptions.*.times_per_day' => ['nullable', 'integer', 'between:1,12'],
            'prescriptions.*.days' => ['nullable', 'integer', 'between:1,365'],
            'prescriptions.*.how' => ['nullable', 'string', 'max:200'],
            'appointment_id' => ['nullable', 'uuid'],
            'weight_kg' => [$isWeight ? 'required' : 'nullable', 'numeric', 'between:0.01,1500'],
            'temperature' => ['nullable', 'numeric', 'between:30,45'],
            ...MediaRules::many('attachments', MediaCollection::Medical, $this->user()->getKey()),
            ...($isVet ? ['amends_id' => ['nullable', 'uuid']] : [
                'doctor_id' => ['nullable', 'uuid'],
                'doctor_name' => ['nullable', 'string', 'max:80'],
                'clinic_name' => ['nullable', 'string', 'max:120'],
                'doctor_phone' => ['nullable', ...$this->phoneRules()],
            ]),
        ];
    }
}
