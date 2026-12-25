<?php

declare(strict_types=1);

namespace Modules\Control\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Control\Http\Requests\SaveSettingsRequest;
use Modules\Media\Domain\Media;
use Modules\Media\Http\MediaResource;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Http\ApiResponse;

/** One door for every group of settings, whatever module it belongs to. */
final class SettingsController
{
    public function __construct(private readonly SettingRegistry $registry, private readonly Settings $settings, private readonly PlatformCache $cache) {}

    public function index(): JsonResponse
    {
        return ApiResponse::ok(array_values(array_map(fn (SettingGroup $group): array => [
            'key' => $group->key,
            'icon' => $group->icon,
            'shared' => $group->shared,
            'changed' => array_keys($this->settings->changed($group->key)),
        ], $this->registry->all())));
    }

    public function show(string $group): JsonResponse
    {
        return ApiResponse::ok($this->group($group));
    }

    public function update(SaveSettingsRequest $request, string $group): JsonResponse
    {
        $this->settings->save($group, $request->fields());
        $this->cache->clear(CacheArea::Pages);

        return ApiResponse::ok($this->group($group), __('control::messages.saved'));
    }

    public function reset(string $group): JsonResponse
    {
        $this->registry->get($group);
        $this->settings->reset($group);
        $this->cache->clear(CacheArea::Pages);

        return ApiResponse::ok($this->group($group), __('control::messages.reset'));
    }

    /** @return array<string, mixed> */
    private function group(string $key): array
    {
        $group = $this->registry->get($key);
        $values = $this->settings->of($key);
        $pictures = array_filter($group->fields(), fn (Field $field): bool => $field->type === 'picture' && $values[$field->name] !== null);

        return [
            'key' => $group->key,
            'icon' => $group->icon,
            'fields' => array_map(fn (Field $field): array => $field->schema(), $group->fields()),
            'values' => $values,
            'changed' => array_keys($this->settings->changed($key)),
            'pictures' => (object) Media::query()->whereKey(array_map(fn (Field $field): mixed => $values[$field->name], array_values($pictures)))->get()
                ->mapWithKeys(fn (Media $media): array => [$media->id => MediaResource::of($media)])->all(),
        ];
    }
}
