<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

use Modules\Shared\Domain\Audit\Audited;

/**
 * One text of the platform the team rewrote, in one or more languages.
 *
 * @property string $id
 * @property string $scope
 * @property string $key
 * @property array<string, string> $value
 */
final class EditedWord extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
