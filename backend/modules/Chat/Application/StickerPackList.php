<?php

declare(strict_types=1);

namespace Modules\Chat\Application;

use Modules\Chat\Domain\StickerPack;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class StickerPackList extends ReferenceList
{
    public function key(): string
    {
        return 'sticker_packs';
    }

    public function model(): string
    {
        return StickerPack::class;
    }

    public function ability(): string
    {
        return 'content.manage';
    }

    public function fields(): array
    {
        return [Field::translated('name', 40)->required(), Field::icon()->required(), Field::number('sort_order', max: 1000)];
    }
}
