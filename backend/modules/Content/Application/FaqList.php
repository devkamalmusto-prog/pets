<?php

declare(strict_types=1);

namespace Modules\Content\Application;

use Modules\Content\Domain\Faq;
use Modules\Shared\Application\Reference\Field;

final class FaqList extends ContentList
{
    public function key(): string
    {
        return 'faqs';
    }

    public function model(): string
    {
        return Faq::class;
    }

    public function label(): string
    {
        return 'question';
    }

    public function order(): array
    {
        return ['sort' => 'asc', 'id' => 'asc'];
    }

    public function fields(): array
    {
        return [
            Field::translated('question', 200)->required(),
            Field::longText('answer', 1500)->required(),
            Field::number('sort', max: 999),
        ];
    }
}
