<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Words;

use Illuminate\Support\Facades\Cache;
use Modules\Shared\Application\Settings\PlatformVersion;
use Modules\Shared\Domain\EditedWord;

/** Texts the team rewrote. They replace the ones in the language files, for the screens and for the API's own messages. */
final class EditedWords
{
    /** Texts of the site and the apps. */
    public const string SCREENS = 'ui';

    /** Messages, notifications and errors this API writes. */
    public const string API = 'api';

    private const string CACHE = 'edited-words';

    /** @var array<string, array<string, array<string, string>>>|null */
    private ?array $all = null;

    /** @return array<string, array<string, string>> key, then language */
    public function of(string $scope): array
    {
        $this->all ??= Cache::rememberForever(self::CACHE, function (): array {
            $all = [];

            foreach (EditedWord::query()->get() as $word) {
                $all[$word->scope][$word->key] = $word->value;
            }

            return $all;
        });

        return $this->all[$scope] ?? [];
    }

    /** @return array<string, string> */
    public function in(string $scope, string $locale): array
    {
        return array_filter(array_map(fn (array $value): ?string => $value[$locale] ?? null, $this->of($scope)), is_string(...));
    }

    /**
     * An empty language goes back to the original. With none left, the whole edit goes.
     *
     * @param  array<string, string|null>  $value
     */
    public function save(string $scope, string $key, array $value): void
    {
        $value = array_filter($value, fn (?string $text): bool => $text !== null && $text !== '');
        $where = ['scope' => $scope, 'key' => $key];

        if ($value === []) {
            EditedWord::query()->where($where)->get()->each->delete();
        } else {
            EditedWord::query()->updateOrCreate($where, ['value' => $value]);
        }

        Cache::forget(self::CACHE);
        $this->all = null;
        PlatformVersion::bump();

        if ($scope === self::API) {
            // Queue workers keep the texts they have read, so they start again after their current job.
            Cache::forever('illuminate:queue:restart', now()->getTimestamp());
        }
    }
}
