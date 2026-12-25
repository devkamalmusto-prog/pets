<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Modules\Directory\Http\Requests\WorkingHoursRules;
use Modules\Shared\Http\ApiRequest;

final class SavePracticeRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'is_open' => ['required', 'boolean'],
            'confirms_itself' => ['required', 'boolean'],
            'slot_minutes' => ['required', 'integer', 'in:10,15,20,30,45,60,90,120'],
            'capacity' => ['required', 'integer', 'between:1,20'],
            'days_ahead' => ['required', 'integer', 'between:1,180'],
            'notice_hours' => ['required', 'integer', 'between:0,168'],
            'days_off' => ['nullable', 'array', 'max:60'],
            'days_off.*' => ['date_format:Y-m-d', 'distinct'],
            'note' => ['nullable', 'string', 'max:300'],
            ...WorkingHoursRules::for('hours'),
        ];
    }
}
