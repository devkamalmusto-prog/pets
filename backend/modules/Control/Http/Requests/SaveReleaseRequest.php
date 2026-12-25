<?php

declare(strict_types=1);

namespace Modules\Control\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Control\Domain\AppPlatform;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Http\ApiRequest;

final class SaveReleaseRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::enum(AppPlatform::class)],
            'version' => ['required', 'string', 'regex:/^\d{1,4}(\.\d{1,4}){1,3}$/', Rule::unique('app_releases', 'version')
                ->where('platform', $this->input('platform'))->withoutTrashed()->ignore($this->route('id'))],
            ...Field::longText('notes', 600)->rules(),
            ...Field::link('link')->rules(),
            'is_required' => ['boolean'],
            'is_stopped' => ['boolean'],
        ];
    }
}
