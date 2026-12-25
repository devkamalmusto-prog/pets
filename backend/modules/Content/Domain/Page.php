<?php

declare(strict_types=1);

namespace Modules\Content\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property string $slug
 * @property TranslatedText $title
 * @property TranslatedText $body
 * @property bool $is_published
 */
final class Page extends Model
{
    protected function casts(): array
    {
        return ['title' => TranslatedText::class, 'body' => TranslatedText::class, 'summary' => TranslatedText::class, 'is_published' => 'boolean'];
    }
}
