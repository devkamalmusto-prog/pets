<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Domain\Media;

/** Frees the space of files nobody attached to anything within a day. */
final class PruneMedia extends Command
{
    protected $signature = 'media:prune';

    protected $description = 'Delete uploaded files that no record uses';

    public function handle(): int
    {
        $query = Media::query()->withTrashed()->whereNull('attachable_id')->where('created_at', '<', now()->subDay());

        foreach ($this->directUses() as [$table, $column]) {
            $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from($table)->whereColumn("{$table}.{$column}", 'media.id'));
        }

        // Pictures of the site itself are named inside its settings.
        $query->whereRaw("NOT EXISTS (SELECT 1 FROM settings WHERE settings.values::text LIKE '%' || media.id || '%')");

        $count = 0;
        $query->lazyById(200)->each(function (Media $media) use (&$count): void {
            Storage::disk($media->disk)->delete($media->paths());
            $media->forceDelete();
            $count++;
        });

        $this->info("{$count} files deleted.");

        return self::SUCCESS;
    }

    /**
     * Every column that points at a file, as the database itself knows them. A new module is covered the day it is added.
     *
     * @return list<array{string, string}>
     */
    private function directUses(): array
    {
        $uses = [];
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                if ($key['foreign_table'] === 'media') {
                    $uses[] = [$table, $key['columns'][0]];
                }
            }
        }

        return $uses;
    }
}
