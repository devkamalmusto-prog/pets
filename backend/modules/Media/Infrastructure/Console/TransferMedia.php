<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Domain\Media;

/** Copies every file to another storage, then points its row there. Safe to stop and run again. */
final class TransferMedia extends Command
{
    protected $signature = 'media:transfer {from : local or s3} {to : local or s3} {--delete : remove the old copy}';

    protected $description = 'Move media between the local disk and external storage';

    public function handle(): int
    {
        $moved = 0;

        foreach (['media-', 'media-private-'] as $prefix) {
            [$from, $to] = [$prefix.$this->argument('from'), $prefix.$this->argument('to')];

            Media::query()->withTrashed()->where('disk', $from)->lazyById(200)->each(function (Media $media) use ($from, $to, &$moved): void {
                foreach ($media->paths() as $path) {
                    $stream = Storage::disk($from)->readStream($path);
                    Storage::disk($to)->writeStream($path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $media->update(['disk' => $to]);
                if ($this->option('delete')) {
                    Storage::disk($from)->delete($media->paths());
                }
                $moved++;
            });
        }

        $this->info("{$moved} files moved.");

        return self::SUCCESS;
    }
}
