<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/** Writes who changed what for records that carry legal or medical weight. */
trait Audited
{
    protected static function bootAudited(): void
    {
        static::created(static fn (Model $model) => self::writeAudit($model, 'created', null));
        static::updated(static fn (Model $model) => self::writeAudit($model, 'updated', self::auditChanges($model)));
        static::registerModelEvent('trashed', static fn (Model $model) => self::writeAudit($model, 'deleted', null));
        static::registerModelEvent('restored', static fn (Model $model) => self::writeAudit($model, 'restored', null));
        static::registerModelEvent('forceDeleted', static fn (Model $model) => self::writeAudit($model, 'purged', null));
    }

    /** @param array<string, mixed>|null $changes */
    private static function writeAudit(Model $model, string $action, ?array $changes): void
    {
        if ($changes === []) {
            return;
        }

        AuditLog::query()->create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $model->getMorphClass(),
            'subject_id' => $model->getKey(),
            'changes' => $changes,
            'ip' => request()->ip(),
        ]);
    }

    /** @return array<string, mixed> */
    private static function auditChanges(Model $model): array
    {
        return Arr::except($model->getChanges(), ['updated_at', 'deleted_at', 'deleted_by', 'location', ...$model->getHidden()]);
    }
}
