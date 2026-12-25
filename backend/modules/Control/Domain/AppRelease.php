<?php

declare(strict_types=1);

namespace Modules\Control\Domain;

use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * One published version of the phone app.
 *
 * @property AppPlatform $platform
 * @property string $version
 * @property TranslatedText|null $notes what is new, shown to people who still have an older one
 * @property string|null $link where to get it
 * @property bool $is_required every older version stops working
 * @property bool $is_stopped this version stops working
 */
final class AppRelease extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['platform' => AppPlatform::class, 'notes' => TranslatedText::class, 'is_required' => 'boolean', 'is_stopped' => 'boolean'];
    }
}
