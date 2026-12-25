<?php

declare(strict_types=1);

namespace Modules\Content\Domain;

use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * A line of the public site that the team rewrites without a release, such as the main heading.
 *
 * @property string $key
 * @property TranslatedText $value
 */
final class SiteText extends Model
{
    protected function casts(): array
    {
        return ['value' => TranslatedText::class];
    }
}
