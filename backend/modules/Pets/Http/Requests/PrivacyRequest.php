<?php

declare(strict_types=1);

namespace Modules\Pets\Http\Requests;

use Modules\Pets\Domain\QrToken;
use Modules\Shared\Http\ApiRequest;

final class PrivacyRequest extends ApiRequest
{
    public function rules(): array
    {
        return array_fill_keys(array_keys(QrToken::PRIVACY), ['sometimes', 'boolean']);
    }
}
