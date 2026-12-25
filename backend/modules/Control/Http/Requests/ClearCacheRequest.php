<?php

declare(strict_types=1);

namespace Modules\Control\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Http\ApiRequest;

final class ClearCacheRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['area' => ['nullable', Rule::enum(CacheArea::class)]];
    }

    /** @return list<CacheArea> one area, or all of them when none is named */
    public function areas(): array
    {
        $area = $this->validated('area');

        return $area === null ? CacheArea::cases() : [CacheArea::from($area)];
    }
}
