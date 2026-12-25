<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property TranslatedText $name
 * @property string $icon
 */
final class Service extends Model
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class];
    }
}
