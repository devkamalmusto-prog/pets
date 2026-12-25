<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

use Modules\Shared\Domain\Audit\Audited;

/**
 * What the team changed in one group of settings. Everything else keeps the value written in the code.
 *
 * @property string $id
 * @property string $group
 * @property array<string, mixed> $values
 */
final class Setting extends Model
{
    use Audited;

    protected function casts(): array
    {
        return ['values' => 'array'];
    }
}
