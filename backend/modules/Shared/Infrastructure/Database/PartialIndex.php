<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Database;

use Illuminate\Support\Facades\DB;

/** Unique among live rows only, so a soft-deleted row never blocks a new one. */
final class PartialIndex
{
    public static function unique(string $table, string ...$columns): void
    {
        $list = implode(', ', $columns);
        $name = $table.'_'.str_replace('"', '', implode('_', $columns)).'_live_unique';

        DB::statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$list}) WHERE deleted_at IS NULL");
    }
}
