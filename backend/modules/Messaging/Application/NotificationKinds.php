<?php

declare(strict_types=1);

namespace Modules\Messaging\Application;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Modules\Identity\Application\Contracts\DeliveryRules;
use Modules\Identity\Domain\User;
use Modules\Messaging\Domain\Channel;
use Modules\Messaging\Domain\DeliveryRule;

/** Every notification the modules can send, with the ways each one travels. */
final class NotificationKinds implements DeliveryRules
{
    /** Kinds that also go out by email until the team decides otherwise. */
    private const array MAILED = [
        'emergency::notifications.sighted', 'pets::notifications.transfer_offered', 'billing::notifications.confirmed', 'billing::notifications.rejected',
        'billing::notifications.ending', 'directory::notifications.vet_approved', 'directory::notifications.organization_approved', 'health::notifications.due',
    ];

    /** @var Collection<string, DeliveryRule>|null */
    private ?Collection $rules = null;

    public function __construct(private readonly MessagingSettings $settings) {}

    /** @return Collection<int, array{key: string, module: string, text: string, push: bool, mail: bool}> */
    public function all(): Collection
    {
        // Each module names its notifications in its own language file, so this list can never miss one.
        return collect(array_keys(Lang::getLoader()->namespaces()))->sort()->values()->flatMap(function (string $module): array {
            $texts = Lang::get("{$module}::notifications");

            return is_array($texts) ? array_map(fn (string $name, string $text): array => [
                'key' => "{$module}::notifications.{$name}",
                'module' => $module,
                'text' => $text,
                ...$this->rule("{$module}::notifications.{$name}"),
            ], array_keys($texts), $texts) : [];
        });
    }

    public function channels(string $key, User $reader): array
    {
        ['push' => $push, 'mail' => $mail] = $this->rule($key);

        return array_values(array_filter([
            $push && $reader->allows('push') && $this->settings->isOn(Channel::Push) ? 'push' : null,
            $mail && $reader->email !== null && $reader->allows('mail') && $this->settings->isOn(Channel::Mail) ? 'mail' : null,
        ]));
    }

    public function change(string $key, bool $push, bool $mail): void
    {
        DeliveryRule::query()->updateOrCreate(['key' => $key], ['push' => $push, 'mail' => $mail]);
        $this->rules = null;
    }

    /** @return array{push: bool, mail: bool} */
    private function rule(string $key): array
    {
        $this->rules ??= DeliveryRule::query()->get()->keyBy('key')->toBase();
        $rule = $this->rules->get($key);

        return ['push' => $rule->push ?? true, 'mail' => $rule->mail ?? in_array($key, self::MAILED, true)];
    }
}
