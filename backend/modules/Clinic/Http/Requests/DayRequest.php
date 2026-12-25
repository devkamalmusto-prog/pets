<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Carbon\CarbonImmutable;
use Modules\Shared\Http\ApiRequest;

final class DayRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['date' => ['nullable', 'date_format:Y-m-d'], 'month' => ['nullable', 'date_format:Y-m']];
    }

    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('date') ?? 'today');
    }

    public function month(): CarbonImmutable
    {
        return CarbonImmutable::parse(($this->input('month') ?? today()->format('Y-m')).'-01');
    }
}
