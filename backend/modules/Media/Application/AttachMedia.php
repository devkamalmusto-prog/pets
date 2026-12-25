<?php

declare(strict_types=1);

namespace Modules\Media\Application;

use Illuminate\Database\Eloquent\Model;
use Modules\Media\Domain\Media;

/** Links uploaded files to a record, in the order given. The request has already checked who uploaded them. */
final class AttachMedia
{
    /** @param list<string> $ids */
    public function handle(Model $target, array $ids): void
    {
        foreach (array_values($ids) as $position => $id) {
            Media::query()->whereKey($id)->whereNull('attachable_id')->update([
                'attachable_type' => $target->getMorphClass(),
                'attachable_id' => $target->getKey(),
                'position' => $position,
            ]);
        }
    }
}
