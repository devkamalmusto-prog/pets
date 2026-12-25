<?php

declare(strict_types=1);

namespace Modules\Content\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property TranslatedText $question
 * @property TranslatedText $answer
 */
final class Faq extends Model
{
    protected function casts(): array
    {
        return ['question' => TranslatedText::class, 'answer' => TranslatedText::class];
    }
}
