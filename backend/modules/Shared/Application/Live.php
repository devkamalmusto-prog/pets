<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

/** Tells people's open pages that something happened, the moment it happens. Without a live server, pages ask again by themselves. */
final class Live
{
    public function isOn(): bool
    {
        return config('broadcasting.default') === 'reverb';
    }

    /**
     * @param  list<string>  $people
     * @param  array<string, mixed>  $data
     */
    public function tell(array $people, string $what, array $data): void
    {
        if ($people !== [] && $this->isOn()) {
            event(new LiveEvent($people, $what, $data));
        }
    }

    /** @return array{key: string, host: string|null, port: int|null, secure: bool|null}|null how a client connects; an empty host means the address it already uses */
    public function address(): ?array
    {
        if (! $this->isOn()) {
            return null;
        }

        return [
            'key' => (string) config('reverb.apps.apps.0.key'),
            'host' => config('pety.live.host'),
            'port' => config('pety.live.port'),
            'secure' => config('pety.live.secure'),
        ];
    }
}
