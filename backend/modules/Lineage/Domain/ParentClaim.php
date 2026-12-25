<?php

declare(strict_types=1);

namespace Modules\Lineage\Domain;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Model;

/**
 * "This pet's father is yours", or "yours is a son of mine": a link that waits for the other owner to agree.
 *
 * @property string|null $pet_id
 * @property string|null $litter_id
 * @property string $parent_id
 * @property ParentRole $role
 * @property string $requested_by
 * @property string $answer_by the owner of the other pet
 * @property RequestStatus $status
 * @property-read Pet|null $pet
 * @property-read Litter|null $litter
 * @property-read Pet $parent
 * @property-read User $requester
 */
final class ParentClaim extends Model
{
    use Audited;

    protected $table = 'pedigree_verifications';

    protected function casts(): array
    {
        return ['role' => ParentRole::class, 'status' => RequestStatus::class];
    }

    /** @return BelongsTo<Pet, $this> */
    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    /** @return BelongsTo<Litter, $this> */
    public function litter(): BelongsTo
    {
        return $this->belongsTo(Litter::class);
    }

    /** @return BelongsTo<Pet, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'parent_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
