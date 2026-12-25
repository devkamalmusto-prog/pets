<?php

declare(strict_types=1);

namespace Modules\Directory\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Geo\Domain\HasAddress;
use Modules\Shared\Domain\Model;

/**
 * @property string $organization_id
 * @property string|null $name
 * @property string|null $phone
 * @property array<string, array{open: string, close: string}|null>|null $working_hours
 * @property bool $is_main
 */
final class Branch extends Model
{
    use HasAddress;

    protected $table = 'organization_branches';

    protected function casts(): array
    {
        return ['working_hours' => 'array', 'is_main' => 'boolean'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
