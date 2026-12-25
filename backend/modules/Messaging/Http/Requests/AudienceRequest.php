<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Modules\Shared\Http\ApiRequest;

final class AudienceRequest extends ApiRequest
{
    public function rules(): array
    {
        return BroadcastRequest::audience();
    }
}
