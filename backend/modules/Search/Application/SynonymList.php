<?php

declare(strict_types=1);

namespace Modules\Search\Application;

use Modules\Search\Domain\Synonym;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class SynonymList extends ReferenceList
{
    public function key(): string
    {
        return 'search_synonyms';
    }

    public function model(): string
    {
        return Synonym::class;
    }

    public function ability(): string
    {
        return 'content.manage';
    }

    public function label(): string
    {
        return 'words';
    }

    public function isPublic(): bool
    {
        return false;
    }

    public function fields(): array
    {
        return [Field::text('words', 300)->required()];
    }
}
