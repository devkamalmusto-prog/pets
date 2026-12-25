<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Audit;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Shared\Domain\Model;

/**
 * @property string $action
 * @property string|null $actor_id
 * @property string $subject_type
 * @property string $subject_id
 * @property array<string, mixed>|null $changes
 */
final class AuditLog extends Model
{
    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
