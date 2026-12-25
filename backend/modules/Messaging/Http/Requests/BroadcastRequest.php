<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\ApiRequest;

final class BroadcastRequest extends ApiRequest
{
    /** Only pages of the platform itself. */
    private const string PATH = 'regex:/^\/(?!\/)[^\s\\\\]*$/';

    public function rules(): array
    {
        return [
            'text' => ['required', 'array:ar,en'],
            'text.ar' => ['required', 'string', 'min:3', 'max:300'],
            'text.en' => ['nullable', 'string', 'max:300'],
            'link' => ['nullable', 'string', 'max:300', self::PATH],
            'push' => ['required', 'boolean'],
            'mail' => ['required', 'boolean'],
            ...self::audience(),
        ];
    }

    public function fields(): array
    {
        $fields = parent::fields();

        return [...$fields, 'text' => array_filter($fields['text']), 'link' => $fields['link'] ?? '/'];
    }

    /** @return array<string, list<mixed>> */
    public static function audience(): array
    {
        return [
            'role_id' => ['nullable', 'uuid', Rule::exists('roles', 'id')->withoutTrashed()],
            'governorate_id' => ['nullable', 'uuid', Rule::exists('governorates', 'id')->withoutTrashed()],
        ];
    }
}
