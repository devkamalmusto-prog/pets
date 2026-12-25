<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Messaging\Domain\Device;
use Modules\Shared\Http\ApiRequest;

final class DeviceRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(Device::PLATFORMS)],
        ];
    }
}
