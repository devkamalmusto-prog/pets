<?php

declare(strict_types=1);

namespace Modules\Control\Application;

use Illuminate\Support\Facades\Cache;
use Modules\Media\Domain\Media;
use Modules\Media\Http\MediaResource;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\Live;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\PlatformVersion;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Application\Words\EditedWords;

/**
 * Everything the site and the apps need before their first screen, in one answer. It carries only what the team changed,
 * because both already know how they were designed.
 */
final class Setup
{
    public function __construct(
        private readonly SettingRegistry $registry,
        private readonly Settings $settings,
        private readonly PlatformCache $cache,
        private readonly EditedWords $words,
        private readonly AppVersions $versions,
        private readonly Live $live,
    ) {}

    /** @return array<string, mixed> */
    public function in(string $locale): array
    {
        $version = PlatformVersion::now();

        $kept = Cache::rememberForever("setup:{$version}:{$locale}", fn (): array => [
            'version' => $version,
            'settings' => $this->shared($locale),
            'words' => $this->words->in(EditedWords::SCREENS, $locale),
            'caches' => ['pages' => $this->cache->state(CacheArea::Pages), 'app' => $this->cache->state(CacheArea::App)],
            'downloads' => $this->versions->downloads(),
        ]);

        // The live address belongs to the server, not to the settings, so it is never kept.
        return [...$kept, 'live' => $this->live->address()];
    }

    /** @return array<string, array<string, mixed>> */
    private function shared(string $locale): array
    {
        $shared = [];

        foreach (array_filter($this->registry->all(), fn (SettingGroup $group): bool => $group->shared) as $group) {
            if ($changed = $this->settings->changed($group->key)) {
                $shared[$group->key] = $this->shown($group, $changed, $locale);
            }
        }

        return $shared;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function shown(SettingGroup $group, array $values, string $locale): array
    {
        $types = array_column(array_map(fn (Field $field): array => ['name' => $field->name, 'type' => $field->type], $group->fields()), 'type', 'name');
        $pictures = Media::query()->whereKey(array_filter(array_intersect_key($values, array_filter($types, fn (string $type): bool => $type === 'picture'))))->get()->keyBy('id');

        foreach ($values as $name => $value) {
            $values[$name] = match ($types[$name]) {
                'picture' => MediaResource::of($pictures[$value] ?? null)?->resolve(),
                'translated', 'translated_long' => $value[$locale] ?? $value[config('app.fallback_locale')] ?? null,
                default => $value,
            };
        }

        return $values;
    }
}
