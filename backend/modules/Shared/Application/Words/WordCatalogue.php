<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Words;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;

/** Every text this API can write, as the language files have it. */
final class WordCatalogue
{
    public function __construct(private readonly Filesystem $files) {}

    /** @return array<string, array<string, string>> key, then language */
    public function all(): array
    {
        $all = [];

        foreach (config('app.supported_locales') as $locale) {
            foreach ([...glob(lang_path("{$locale}/*.php")) ?: [], ...glob(base_path("modules/*/lang/{$locale}/*.php")) ?: []] as $file) {
                $module = preg_match('#/modules/(\w+)/lang/#', $file, $found) ? strtolower($found[1]).'::' : '';

                foreach (Arr::dot($this->files->getRequire($file)) as $key => $text) {
                    if (is_string($text) && $text !== '') {
                        $all[$module.basename($file, '.php').'.'.$key][$locale] = $text;
                    }
                }
            }
        }

        return $all;
    }

    /** @return list<string> the places of names and numbers in a text, such as ":pet" */
    public static function places(string $text): array
    {
        preg_match_all('/:[a-z_]+/i', $text, $found);

        return array_values(array_unique(array_map(strtolower(...), $found[0])));
    }
}
