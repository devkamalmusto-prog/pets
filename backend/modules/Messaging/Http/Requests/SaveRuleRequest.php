<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Messaging\Application\NotificationKinds;
use Modules\Shared\Http\ApiRequest;

final class SaveRuleRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'key' => ['required', Rule::in(app(NotificationKinds::class)->all()->pluck('key'))],
            'push' => ['required', 'boolean'],
            'mail' => ['required', 'boolean'],
        ];
    }
}
