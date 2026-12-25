<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Shared\Domain\BusinessException;
use Modules\Shared\Domain\Contracts\HasDependents;

/** The one place that restores rows and decides whether a permanent delete is allowed. */
final class TrashBin
{
    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return T
     */
    public function restore(Builder $query, string $id): Model
    {
        $record = $this->trashed($query)->findOrFail($id);
        $record->restore();

        return $record;
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     */
    public function purge(Builder $query, string $id): void
    {
        $record = $this->trashed($query)->findOrFail($id);
        $links = $this->links($record);

        if ($links !== []) {
            throw BusinessException::because('shared::errors.has_dependents', 409, meta: ['dependents' => $links]);
        }

        $record->forceDelete();
    }

    /**
     * How many linked rows, deleted ones included, still depend on the record.
     *
     * @return array<string, int>
     */
    public function links(Model $record): array
    {
        if (! $record instanceof HasDependents || $record->dependents() === []) {
            return [];
        }

        $counts = [];
        foreach ($record->dependents() as $relation) {
            $counts[$relation.' as '.$relation.'_links'] = static fn (Builder $q) => $q->withoutGlobalScope(SoftDeletingScope::class);
        }
        $record->loadCount($counts);

        $links = [];
        foreach ($record->dependents() as $relation) {
            $links[$relation] = (int) $record->getAttribute($relation.'_links');
        }

        return array_filter($links);
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    private function trashed(Builder $query): Builder
    {
        return $query->onlyTrashed();
    }
}
