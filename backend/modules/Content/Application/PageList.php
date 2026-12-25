<?php

declare(strict_types=1);

namespace Modules\Content\Application;

use Modules\Content\Domain\Page;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\SlugGenerator;

final class PageList extends ContentList
{
    public function key(): string
    {
        return 'pages';
    }

    public function model(): string
    {
        return Page::class;
    }

    public function label(): string
    {
        return 'title';
    }

    public function fields(): array
    {
        return [
            Field::translated('title')->required(),
            Field::translated('summary', 200),
            Field::longText('body')->required(),
            Field::toggle('is_published')->required(),
        ];
    }

    public function generated(array $fields): array
    {
        return ['slug' => app(SlugGenerator::class)->for(Page::class, $fields['title']['en'])];
    }
}
