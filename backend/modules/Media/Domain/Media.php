<?php

declare(strict_types=1);

namespace Modules\Media\Domain;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Shared\Domain\Model;

/**
 * @property MediaCollection $collection
 * @property string|null $uploader_id
 * @property string $disk
 * @property string $path
 * @property string|null $thumb_path
 * @property string $mime
 * @property int $bytes
 * @property int|null $width
 * @property int|null $height
 * @property string|null $original_name
 */
final class Media extends Model
{
    protected $table = 'media';

    protected function casts(): array
    {
        return ['collection' => MediaCollection::class];
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return list<string> */
    public function paths(): array
    {
        return array_values(array_filter([$this->path, $this->thumb_path]));
    }
}
