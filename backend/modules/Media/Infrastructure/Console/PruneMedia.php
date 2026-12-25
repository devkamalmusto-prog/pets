<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Domain\Media;

/** Frees the space of files nobody attached to anything within a day. */
final class PruneMedia extends Command
{
    /** Columns on other tables that point at a file directly. */
    private const array DIRECT_USES = [
        'users' => ['avatar_id'],
        'pets' => ['photo_id'],
        'organizations' => ['logo_id', 'cover_id', 'license_id'],
        'vet_profiles' => ['license_id'],
        'community_groups' => ['cover_id'],
        'site_blocks' => ['picture_id'],
    ];

    protected $signature = 'media:prune';

    protected $description = 'Delete uploaded files that no record uses';

    public function handle(): int
    {
        $query = Media::query()->withTrashed()->whereNull('attachable_id')->where('created_at', '<', now()->subDay());

        foreach (self::DIRECT_USES as $table => $columns) {
            foreach ($columns as $column) {
                $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from($table)->whereColumn("{$table}.{$column}", 'media.id'));
            }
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
}
