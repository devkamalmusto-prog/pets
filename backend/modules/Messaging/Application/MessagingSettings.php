<?php

declare(strict_types=1);

namespace Modules\Messaging\Application;

use Illuminate\Support\Arr;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\ChannelSettings;

/** The settings the team writes in the admin area. They are read when a message is sent, so a change works at once. */
final class MessagingSettings
{
    /** Until a provider is connected, every SMS code is this one. */
    private const string TRIAL_CODE = '123456';

    private const array DEFAULTS = [
        'mail' => ['enabled' => false, 'host' => null, 'port' => 587, 'encryption' => 'tls', 'username' => null, 'password' => null, 'from_address' => null, 'from_name' => null],
        'sms' => ['enabled' => false, 'url' => null, 'method' => 'post', 'format' => 'json', 'to_field' => 'to', 'text_field' => 'text', 'auth_header' => null, 'extra' => null],
        'push' => [
            'enabled' => false,
            'service_account' => null,
            'sender_id' => null,
            'web_api_key' => null,
            'web_app_id' => null,
            'vapid_key' => null,
            'android_api_key' => null,
            'android_app_id' => null,
            'ios_api_key' => null,
            'ios_app_id' => null,
            'ios_bundle_id' => null,
        ],
    ];

    /** Values that go in but never come out again. */
    private const array SECRETS = ['mail' => ['password'], 'sms' => ['auth_header', 'extra'], 'push' => ['service_account']];

    /** @var array<string, array<string, mixed>> */
    private array $read = [];

    /** @return array<string, mixed> */
    public function of(Channel $channel): array
    {
        return $this->read[$channel->value] ??= [
            ...self::DEFAULTS[$channel->value],
            ...ChannelSettings::query()->where('channel', $channel)->first()->values ?? [],
        ];
    }

    /**
     * The same settings for a screen: a secret only tells whether it is there.
     *
     * @return array<string, mixed>
     */
    public function shown(Channel $channel): array
    {
        $values = $this->of($channel);
        foreach (self::SECRETS[$channel->value] as $secret) {
            $values["has_{$secret}"] = $values[$secret] !== null;
            unset($values[$secret]);
        }

        return $channel === Channel::Push ? [...$values, ...$this->firebaseProject()] : $values;
    }

    /**
     * What a phone or browser needs to receive messages. All of it is public by design.
     *
     * @return array<string, mixed>|null
     */
    public function pushClient(): ?array
    {
        $values = $this->of(Channel::Push);

        return $values['enabled'] ? [...Arr::except($values, ['enabled', 'service_account']), 'project_id' => $this->firebaseProject()['project_id']] : null;
    }

    /** @return array{project_id: string|null, client_email: string|null} */
    private function firebaseProject(): array
    {
        $file = $this->of(Channel::Push)['service_account'];

        return ['project_id' => $file['project_id'] ?? null, 'client_email' => $file['client_email'] ?? null];
    }

    /**
     * An empty secret keeps the one already saved.
     *
     * @param  array<string, mixed>  $values
     */
    public function save(Channel $channel, array $values): void
    {
        $kept = array_filter($values, fn (mixed $value, string $name): bool => $value !== null || ! in_array($name, self::SECRETS[$channel->value], true), ARRAY_FILTER_USE_BOTH);
        $row = ChannelSettings::query()->firstOrNew(['channel' => $channel], ['revision' => 0]);
        $row->fill(['values' => [...$this->of($channel), ...$kept], 'revision' => $row->revision + 1])->save();
        unset($this->read[$channel->value]);
    }

    public function isOn(Channel $channel): bool
    {
        return (bool) $this->of($channel)['enabled'];
    }

    public function trialCode(): ?string
    {
        return $this->isOn(Channel::Sms) ? null : self::TRIAL_CODE;
    }
}
