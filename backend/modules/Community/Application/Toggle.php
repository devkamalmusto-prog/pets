<?php

declare(strict_types=1);

namespace Modules\Community\Application;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Likes, follows and memberships: one row on or off, and the counter beside it, in one transaction. */
final class Toggle
{
    /**
     * @param  array<string, string>  $row
     * @return bool whether it is on now
     */
    public function handle(string $table, array $row, Model $counted, string $counter): bool
    {
        return DB::transaction(function () use ($table, $row, $counted, $counter): bool {
            $removed = DB::table($table)->where($row)->delete() > 0;
            $added = ! $removed && DB::table($table)->insertOrIgnore($row) > 0;

            if ($removed || $added) {
                $counted->newQuery()->whereKey($counted->getKey())->toBase()->update([
                    $counter => DB::raw("GREATEST({$counter} ".($added ? '+' : '-').' 1, 0)'),
                ]);
            }

            return ! $removed;
        });
    }
}
