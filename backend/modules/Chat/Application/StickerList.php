<?php

declare(strict_types=1);

namespace Modules\Chat\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Chat\Domain\Sticker;
use Modules\Media\Http\MediaResource;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;
use Modules\Shared\Domain\Model;

final class StickerList extends ReferenceList
{
    public function key(): string
    {
        return 'stickers';
    }

    public function model(): string
    {
        return Sticker::class;
    }

    public function ability(): string
    {
        return 'content.manage';
    }

    public function parent(): string
    {
        return 'pack_id';
    }

    public function fields(): array
    {
        return [
            Field::reference('pack_id', 'sticker_packs', 'sticker_packs')->required(),
            Field::translated('name', 40)->required(),
            Field::picture('picture_id')->required(),
            Field::number('sort_order', max: 1000),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->with('picture');
    }

    public function pictures(Model $row): array
    {
        return $row instanceof Sticker && $row->picture !== null ? [$row->picture->id => MediaResource::of($row->picture)] : [];
    }
}
