<?php

declare(strict_types=1);

namespace Modules\Messaging\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Modules\Messaging\Application\MessagingSettings;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Infrastructure\Push\ServiceAccount;
use Modules\Shared\Http\ApiRequest;

final class SaveChannelRequest extends ApiRequest
{
    private const string WORD = 'regex:/^[\w.:\-]+$/';

    public function channel(): Channel
    {
        return Channel::from((string) $this->route('channel'));
    }

    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean'], ...match ($this->channel()) {
            Channel::Mail => [
                'host' => ['required_if_accepted:enabled', 'nullable', 'string', 'max:190', self::WORD],
                'port' => ['required_if_accepted:enabled', 'nullable', 'integer', 'between:1,65535'],
                'encryption' => ['required', 'in:tls,ssl,none'],
                'username' => ['nullable', 'string', 'max:190'],
                'password' => ['nullable', 'string', 'max:300'],
                'from_address' => ['required_if_accepted:enabled', 'nullable', 'email', 'max:160'],
                'from_name' => ['nullable', 'string', 'max:80'],
            ],
            Channel::Sms => [
                'url' => ['required_if_accepted:enabled', 'nullable', 'url:https', 'max:300'],
                'method' => ['required', 'in:post,get'],
                'format' => ['required', 'in:json,form'],
                'to_field' => ['required', 'string', 'max:60', self::WORD],
                'text_field' => ['required', 'string', 'max:60', self::WORD],
                'auth_header' => ['nullable', 'string', 'max:500'],
                'extra' => ['nullable', 'json', 'max:2000'],
            ],
            Channel::Push => [
                'service_account' => [$this->hasServiceAccount() ? 'nullable' : 'required_if_accepted:enabled', 'json', 'max:6000', $this->googleKeyFile()],
                ...array_fill_keys(
                    ['sender_id', 'web_api_key', 'web_app_id', 'vapid_key', 'android_api_key', 'android_app_id', 'ios_api_key', 'ios_app_id', 'ios_bundle_id'],
                    ['nullable', 'string', 'max:200', self::WORD],
                ),
            ],
        }];
    }

    public function fields(): array
    {
        $fields = parent::fields();
        foreach (['service_account', 'extra'] as $file) {
            if (isset($fields[$file])) {
                $fields[$file] = json_decode($fields[$file], true);
            }
        }
        if (isset($fields['service_account'])) {
            $fields['service_account'] = Arr::only($fields['service_account'], ['project_id', 'client_email', 'private_key']);
        }

        return $fields;
    }

    private function hasServiceAccount(): bool
    {
        return app(MessagingSettings::class)->of(Channel::Push)['service_account'] !== null;
    }

    private function googleKeyFile(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $file = json_decode((string) $value, true);
            if (ServiceAccount::from(is_array($file) ? $file : null) === null) {
                $fail('messaging::errors.wrong_key_file')->translate();
            }
        };
    }
}
