<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;

final class TaxonomySeeder extends Seeder
{
    /** Adds what is missing and leaves everything an administrator has changed, so it is safe to run again. */
    public function run(): void
    {
        /** @var array<string, array{string, string, string, string}> $all */
        $all = require __DIR__.'/taxonomy.php';
        foreach (array_keys($all) as $sort => $key) {
            [$ar, $en, $icon, $breeds] = $all[$key];
            $species = Species::query()->withTrashed()->firstOrCreate(['key' => $key], ['name' => compact('ar', 'en'), 'icon' => $icon, 'sort' => $sort]);
            $known = Breed::query()->withTrashed()->where('species_id', $species->id)->pluck('slug')->flip();

            foreach ($this->breeds($breeds) as $slug => $name) {
                if (! $known->has($slug)) {
                    Breed::query()->create(['species_id' => $species->id, 'slug' => $slug, 'name' => $name]);
                }
            }
        }
    }

    /** @return array<string, array{ar: string, en: string}> */
    private function breeds(string $list): array
    {
        $breeds = [];
        foreach (preg_split('/[,\n]/', $list, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            [$ar, $en] = array_map(trim(...), explode('=', $entry));
            $breeds[Str::slug($en)] = compact('ar', 'en');
        }

        return $breeds;
    }
}
