<?php

declare(strict_types=1);

namespace Modules\Media\Application;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Modules\Media\Domain\Media;
use Modules\Media\Domain\MediaCollection;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Domain\BusinessException;
use Throwable;

/**
 * Images are always decoded and written again as WebP: that shrinks them, drops the camera's GPS data
 * and leaves nothing behind that only looked like an image.
 */
final class StoreUpload
{
    public function __construct(private readonly ImageManager $images, private readonly Settings $settings) {}

    public function handle(UploadedFile $file, MediaCollection $collection, ?string $uploaderId): Media
    {
        $disk = (string) config('media.disks.'.($collection->isPrivate() ? 'private' : 'public'));
        $base = $collection->value.'/'.now()->format('Y/m').'/'.Str::lower(Str::random(32));

        $stored = $file->getMimeType() === 'application/pdf'
            ? $this->document($file, $disk, $base)
            : $this->image($file, $disk, $base, $collection);

        return Media::query()->create([
            'uploader_id' => $uploaderId,
            'collection' => $collection,
            'disk' => $disk,
            'original_name' => $collection->isPrivate() ? Str::limit(basename($file->getClientOriginalName()), 110, '') : null,
            ...$stored,
        ])->refresh();
    }

    /** @return array<string, mixed> */
    private function document(UploadedFile $file, string $disk, string $base): array
    {
        $path = "{$base}.pdf";
        Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));

        return ['path' => $path, 'mime' => 'application/pdf', 'bytes' => (int) $file->getSize()];
    }

    /** @return array<string, mixed> */
    private function image(UploadedFile $file, string $disk, string $base, MediaCollection $collection): array
    {
        try {
            $image = $this->images->decodePath($file->getPathname())->orient();
        } catch (Throwable) {
            throw BusinessException::because('media::errors.unreadable_image', field: 'file');
        }

        $edge = min($collection->maxEdge(), $collection->isPrivate() ? PHP_INT_MAX : $this->settings->int('files.photo_edge'));
        $full = $this->webp($image->scaleDown($edge, $edge));
        $size = ['width' => $image->width(), 'height' => $image->height()];
        $small = $this->settings->int('files.thumb_edge');
        $thumb = $this->webp($image->scaleDown($small, $small));

        Storage::disk($disk)->put("{$base}.webp", $full);
        Storage::disk($disk)->put("{$base}-s.webp", $thumb);

        return ['path' => "{$base}.webp", 'thumb_path' => "{$base}-s.webp", 'mime' => 'image/webp', 'bytes' => strlen($full) + strlen($thumb), ...$size];
    }

    private function webp(ImageInterface $image): string
    {
        return $image->encodeUsingMediaType('image/webp', quality: $this->settings->int('files.quality'))->toString();
    }
}
