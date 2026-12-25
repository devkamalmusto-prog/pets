<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Words;

use Closure;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;

/** Reads the language files, then puts the team's own texts over them. */
final class EditedWordsLoader implements Loader
{
    /** @param Closure(): EditedWords $words asked anew for each file, because this loader outlives a request */
    public function __construct(private readonly Loader $files, private readonly Closure $words) {}

    /**
     * @param  string  $locale
     * @param  string  $group
     * @param  string|null  $namespace
     * @return array<array-key, mixed>
     */
    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->files->load($locale, $group, $namespace);
        $prefix = ($namespace === null || $namespace === '*' ? '' : "{$namespace}::")."{$group}.";

        foreach (($this->words)()->in(EditedWords::API, $locale) as $key => $text) {
            if (str_starts_with($key, $prefix)) {
                Arr::set($lines, substr($key, strlen($prefix)), $text);
            }
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    /** @return array<string, string> */
    public function namespaces(): array
    {
        return $this->files->namespaces();
    }
}
