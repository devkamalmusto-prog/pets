<?php

declare(strict_types=1);

namespace Modules\Identity\Application;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Who may not see or write to whom. A block works in both directions. */
final class Blocks
{
    public static function between(string $one, string $other): bool
    {
        return DB::table('user_blocks')->where(fn (Builder $q) => $q->where('user_id', $one)->where('blocked_id', $other))
            ->orWhere(fn (Builder $q) => $q->where('user_id', $other)->where('blocked_id', $one))->exists();
    }

    /** Leaves out rows whose person blocked the reader, or was blocked by them. */
    public static function hide(Builder $query, string $readerId, string $column): Builder
    {
        return $query->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('user_blocks')->where('user_id', $readerId)->whereColumn('blocked_id', $column))
            ->whereNotExists(fn (Builder $q) => $q->selectRaw('1')->from('user_blocks')->where('blocked_id', $readerId)->whereColumn('user_id', $column));
    }
}
