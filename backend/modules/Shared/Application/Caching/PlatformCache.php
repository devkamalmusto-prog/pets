<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Caching;

use Closure;
use Illuminate\Support\Facades\Cache;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\PlatformVersion;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\Settings;

/** Every kept answer goes through here, so one page in the admin area controls them all. */
final class PlatformCache
{
    public const string SETTINGS = 'caches';

    /** After its time an answer may still be shown once, while the new one is made in the background. */
    private const int STALE = 5;

    private const string STAMPS = 'cache-stamps';

    /** @var array<string, string>|null */
    private ?array $stamps = null;

    public function __construct(private readonly Settings $settings) {}

    public static function settings(): SettingGroup
    {
        return new SettingGroup(self::SETTINGS, 'zap', fn (): array => array_merge(...array_map(fn (CacheArea $area): array => [
            Field::toggle("{$area->value}_on")->default(true),
            Field::number("{$area->value}_seconds", 5, 2592000)->required()->default($area->seconds()),
        ], CacheArea::cases())));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $make
     * @return T
     */
    public function remember(CacheArea $area, string $key, Closure $make): mixed
    {
        ['on' => $on, 'seconds' => $seconds] = $this->state($area);

        return $on ? Cache::flexible($this->name($area, $key), [$seconds, $seconds * self::STALE], $make) : $make();
    }

    public function forget(CacheArea $area, string $key): void
    {
        Cache::forget($this->name($area, $key));
    }

    /** Whatever was kept there is never read again, and leaves the memory when its time ends. */
    public function clear(CacheArea ...$areas): void
    {
        $this->stamps = [...$this->stamps(), ...array_fill_keys(array_column($areas, 'value'), (string) now()->getTimestampMs())];
        Cache::forever(self::STAMPS, $this->stamps);
        PlatformVersion::bump();
    }

    /** @return array{on: bool, seconds: int, stamp: string} */
    public function state(CacheArea $area): array
    {
        $values = $this->settings->of(self::SETTINGS);

        return [
            'on' => (bool) $values["{$area->value}_on"],
            'seconds' => (int) $values["{$area->value}_seconds"],
            'stamp' => $this->stamps()[$area->value] ?? '0',
        ];
    }

    private function name(CacheArea $area, string $key): string
    {
        return implode(':', [$area->value, $this->stamps()[$area->value] ?? '0', $key]);
    }

    /** @return array<string, string> */
    private function stamps(): array
    {
        return $this->stamps ??= Cache::get(self::STAMPS, []);
    }
}
