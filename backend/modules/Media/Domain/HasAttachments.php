<?php

declare(strict_types=1);

namespace Modules\Media\Domain;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** @property-read Collection<int, Media> $attachments */
trait HasAttachments
{
    /** @return MorphMany<Media, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Media::class, 'attachable')->orderBy('position');
    }
}
