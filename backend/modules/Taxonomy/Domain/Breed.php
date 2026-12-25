<?php

declare(strict_types=1);

namespace Modules\Taxonomy\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * @property string $species_id
 * @property string $slug
 * @property TranslatedText $name
 */
final class Breed extends Model
{
    protected function casts(): array
    {
        return ['name' => TranslatedText::class, 'genetic_risks' => TranslatedText::class, 'care_guidelines' => TranslatedText::class];
    }
}
