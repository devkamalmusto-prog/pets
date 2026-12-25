<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

/** A booking the desk writes: for a pet by the code on its card, or for someone who has no account. */
final class WriteBookingRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->normalizePhone('guest_phone');
        if (is_string($code = $this->input('pet_code'))) {
            $this->merge(['pet_code' => mb_strtoupper(trim($code))]);
        }
    }

    public function rules(): array
    {
        return [
            'pet_code' => ['nullable', 'string', 'size:8', Rule::exists('qr_tokens', 'code')->withoutTrashed()],
            'guest_name' => ['nullable', 'required_without:pet_code', 'string', 'max:80'],
            'guest_phone' => ['nullable', ...$this->phoneRules()],
            'guest_pet' => ['nullable', 'string', 'max:60'],
            'offer_id' => ['nullable', 'uuid'],
            'vet_profile_id' => ['nullable', 'uuid'],
            'starts_at' => ['required', 'date', 'after:'.today()->subDay()->toDateString()],
            'minutes' => ['nullable', 'integer', 'between:5,480'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
