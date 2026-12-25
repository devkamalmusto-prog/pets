<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Modules\Shared\Domain\Concerns\SoftDeletesWithActor;

/**
 * @property string $id
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
abstract class Model extends Eloquent
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory, HasUuids, SoftDeletesWithActor;

    /** Rows are only written from validated data objects, never from raw input. */
    protected $guarded = ['id', 'deleted_at', 'deleted_by'];
}
