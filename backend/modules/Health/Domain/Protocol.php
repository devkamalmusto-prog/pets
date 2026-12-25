<?php

declare(strict_types=1);

namespace Modules\Health\Domain;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Shared\Domain\ValueObjects\TranslatedText;

/**
 * A routine that repeats: a vaccine, a deworming, a yearly check.
 *
 * @property string $species_id
 * @property RecordKind $kind
 * @property TranslatedText $name
 * @property int $min_age_weeks
 * @property int|null $repeat_days
 * @property bool $is_mandatory
 */
final class Protocol extends Model implements HasDependents
{
    protected $table = 'vaccination_protocols';

    protected function casts(): array
    {
        return ['kind' => RecordKind::class, 'name' => TranslatedText::class, 'is_mandatory' => 'boolean'];
    }

    public function dependents(): array
    {
        return ['records'];
    }

    /** @return HasMany<MedicalRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }
}
