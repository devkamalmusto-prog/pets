<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Settings;

use Illuminate\Support\Facades\Cache;
use Modules\Shared\Domain\Setting;

/** Reads and writes what the team can change. One small answer from the cache serves a whole request. */
final class Settings
{
    private const string CACHE = 'settings';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $saved = null;

    public function __construct(private readonly SettingRegistry $registry) {}

    /** @return array<string, mixed> */
    public function of(string $group): array
    {
        return [...$this->registry->get($group)->defaults(), ...$this->changed($group)];
    }

    /** "visits.pin_minutes" */
    public function get(string $path): mixed
    {
        [$group, $name] = explode('.', $path, 2);

        return $this->of($group)[$name] ?? null;
    }

    public function int(string $path): int
    {
        return (int) $this->get($path);
    }

    /**
     * Only what differs from the code.
     *
     * @return array<string, mixed>
     */
    public function changed(string $group): array
    {
        $this->saved ??= Cache::rememberForever(self::CACHE, fn (): array => Setting::query()->get()
            ->mapWithKeys(fn (Setting $row): array => [$row->group => $row->values])->all());

        return $this->saved[$group] ?? [];
    }

    /** @param array<string, mixed> $values */
    public function save(string $group, array $values): void
    {
        $defaults = $this->registry->get($group)->defaults();
        $changed = array_filter(
            [...$this->changed($group), ...$values],
            fn (mixed $value, string $name): bool => array_key_exists($name, $defaults) && $value !== $defaults[$name],
            ARRAY_FILTER_USE_BOTH,
        );

        Setting::query()->updateOrCreate(['group' => $group], ['values' => $changed]);
        $this->forget();
    }

    public function reset(string $group): void
    {
        Setting::query()->where('group', $group)->get()->each->delete();
        $this->forget();
    }

    private function forget(): void
    {
        Cache::forget(self::CACHE);
        $this->saved = null;
        PlatformVersion::bump();
    }
}
