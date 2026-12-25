<?php

declare(strict_types=1);

namespace Modules\Content\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Content\Domain\Block;
use Modules\Media\Http\MediaResource;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Domain\Model;

final class BlockList extends ContentList
{
    public function key(): string
    {
        return 'site_blocks';
    }

    public function model(): string
    {
        return Block::class;
    }

    public function label(): string
    {
        return 'title';
    }

    public function fields(): array
    {
        return [
            Field::translated('title', 120)->required(),
            Field::longText('body', 1200),
            Field::picture('picture_id'),
            Field::icon(),
            Field::translated('button', 60),
            Field::place('link'),
            Field::toggle('is_shown')->default(true),
            Field::number('sort', max: 999),
        ];
    }

    public function query(): Builder
    {
        return parent::query()->with('picture');
    }

    public function pictures(Model $row): array
    {
        return $row instanceof Block && $row->picture !== null ? [$row->picture->id => MediaResource::of($row->picture)] : [];
    }
}
