<?php

declare(strict_types=1);

namespace Modules\Control\Application;

use Illuminate\Support\Facades\Cache;
use Modules\Control\Domain\AppRelease;
use Modules\Control\Domain\AppState;
use Modules\Shared\Application\Settings\PlatformVersion;

/** Decides whether a phone's version still works. Phones send it with every request as "X-App: android/1.4.0". */
final class AppVersions
{
    private const string HEADER = '#^(android|ios)/(\d{1,4}(?:\.\d{1,4}){0,3})#';

    /** @return array{platform: string, version: string}|null null for a browser */
    public static function read(?string $header): ?array
    {
        return preg_match(self::HEADER, (string) $header, $found) ? ['platform' => $found[1], 'version' => $found[2]] : null;
    }

    /**
     * @param  array{platform: string, version: string}  $app
     * @return array{state: AppState, latest: string|null, notes: string|null, link: string|null}
     */
    public function state(array $app): array
    {
        $releases = array_filter($this->all(), fn (array $row): bool => $row['platform'] === $app['platform']);
        $newer = array_filter($releases, fn (array $row): bool => ! $row['is_stopped'] && version_compare($row['version'], $app['version'], '>'));
        usort($newer, fn (array $a, array $b): int => version_compare($b['version'], $a['version']));

        $own = array_find($releases, fn (array $row): bool => $row['version'] === $app['version']);
        $stopped = ($own['is_stopped'] ?? false) || array_any($newer, fn (array $row): bool => $row['is_required']);
        $latest = $newer[0] ?? null;

        return [
            'state' => match (true) {
                $stopped => AppState::Stopped,
                $latest !== null => AppState::Update,
                default => AppState::Current,
            },
            'latest' => $latest['version'] ?? null,
            'notes' => $latest['notes'][app()->getLocale()] ?? $latest['notes'][config('app.fallback_locale')] ?? null,
            'link' => $latest['link'] ?? null,
        ];
    }

    /**
     * Where to get the newest version of each kind, for the site.
     *
     * @return array<string, string>
     */
    public function downloads(): array
    {
        $releases = array_filter($this->all(), fn (array $row): bool => ! $row['is_stopped'] && $row['link'] !== null);
        usort($releases, fn (array $a, array $b): int => version_compare($a['version'], $b['version']));

        return array_column($releases, 'link', 'platform');
    }

    /** @return list<array{platform: string, version: string, notes: array<string, string>|null, link: string|null, is_required: bool, is_stopped: bool}> */
    private function all(): array
    {
        return Cache::rememberForever('app-releases:'.PlatformVersion::now(), fn (): array => array_map(fn (AppRelease $row): array => [
            'platform' => $row->platform->value,
            'version' => $row->version,
            'notes' => $row->notes?->values,
            'link' => $row->link,
            'is_required' => $row->is_required,
            'is_stopped' => $row->is_stopped,
        ], array_values(AppRelease::query()->get()->all())));
    }
}
