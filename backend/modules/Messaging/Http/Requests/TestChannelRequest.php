<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Modules\Messaging\Domain\Channel;
use Modules\Shared\Http\ApiRequest;

final class TestChannelRequest extends ApiRequest
{
    public function channel(): Channel
    {
        return Channel::from((string) $this->route('channel'));
    }

    protected function prepareForValidation(): void
    {
        if ($this->channel() === Channel::Sms) {
            $this->normalizePhone('to');
        }
    }

    public function rules(): array
    {
        return ['to' => match ($this->channel()) {
            Channel::Mail => ['required', 'email', 'max:160'],
            Channel::Sms => ['required', ...$this->phoneRules()],
            Channel::Push => ['prohibited'],
        }];
    }
}
