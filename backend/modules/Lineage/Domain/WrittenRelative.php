<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Media\Domain\Media;
use Modules\Pets\Domain\Gender;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;
use Modules\Taxonomy\Domain\Breed;

/**
 * A relative that has no card here, written down by the owner from memory or from old papers.
 *
 * @property string $pet_id
 * @property RelativeKind $kind
 * @property string|null $place where an ancestor stands: "s" is the father, "sd" the father's mother
 * @property string $name
 * @property Gender|null $gender
 * @property string|null $breed_id
 * @property string|null $photo_id
 * @property int|null $birth_year
 * @property string|null $note
 * @property-read Breed|null $breed
 * @property-read Media|null $photo
 */
final class WrittenRelative extends Model
{
    use Audited;

    public const int PER_PET = 60;

    protected function casts(): array
    {
        return ['kind' => RelativeKind::class, 'gender' => Gender::class];
    }

    /** @return BelongsTo<Breed, $this> */
    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    /** @return BelongsTo<Media, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
