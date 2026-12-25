<?php

declare(strict_types=1);

namespace Modules\Pets\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\WorkAbility;
use Modules\Geo\Domain\HasAddress;
use Modules\Identity\Domain\User;
use Modules\Media\Domain\Media;
use Modules\Search\Domain\Searchable;
use Modules\Search\Domain\SearchEntry;
use Modules\Shared\Domain\Audit\Audited;
use Modules\Shared\Domain\Contracts\HasDependents;
use Modules\Shared\Domain\Model;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;

/**
 * @property string $owner_id
 * @property string|null $organization_id
 * @property string $slug
 * @property string $name
 * @property string $species_id
 * @property string|null $breed_id
 * @property Gender|null $gender
 * @property CarbonImmutable|null $birth_date
 * @property bool $is_birth_estimated
 * @property bool $is_age_verified
 * @property string|null $microchip_number
 * @property string|null $passport_number
 * @property string|null $color
 * @property string|null $coat_type
 * @property string|null $weight_kg
 * @property string|null $blood_type
 * @property bool|null $is_neutered
 * @property bool $seeks_mate the owner looks for a mate
 * @property string|null $distinctive_marks
 * @property string|null $temperament
 * @property string|null $allergies
 * @property string|null $chronic_conditions
 * @property string|null $dietary_notes
 * @property string|null $emergency_instructions
 * @property string|null $sire_id
 * @property string|null $dam_id
 * @property string|null $litter_id
 * @property string|null $photo_id
 * @property PetStatus $status
 * @property bool $is_public
 * @property int $followers_count
 * @property-read User $owner
 * @property-read Organization|null $organization
 * @property-read Species $species
 * @property-read Breed|null $breed
 * @property-read Media|null $photo
 * @property-read QrToken $qr
 */
final class Pet extends Model implements HasDependents
{
    use Audited, HasAddress, Searchable;

    /** What a pet is shown with nearly everywhere. */
    public const array SUMMARY = ['species', 'breed', 'photo'];

    /** @var list<string> relations of other modules that forbid permanent deletion */
    private static array $dependents = [];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => PetStatus::class,
            'birth_date' => 'immutable_date',
            'is_birth_estimated' => 'boolean',
            'is_age_verified' => 'boolean',
            'is_neutered' => 'boolean',
            'is_public' => 'boolean',
            'seeks_mate' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        self::saved(static fn (Pet $pet) => PetChanged::dispatch($pet->id));
        self::registerModelEvent('trashed', static fn (Pet $pet) => PetChanged::dispatch($pet->id));
    }

    /** Lets a module above this one protect the rows it hangs on a pet. */
    public static function protectBy(string $relation): void
    {
        if (! in_array($relation, self::$dependents, true)) {
            self::$dependents[] = $relation;
        }
    }

    public function dependents(): array
    {
        return self::$dependents;
    }

    public function searchEntry(): ?SearchEntry
    {
        if (! $this->is_public) {
            return null;
        }

        return new SearchEntry(
            title: $this->name,
            link: "/pets/{$this->slug}",
            icon: $this->species->icon,
            subtitle: (string) ($this->breed->name ?? $this->species->name),
            imageId: $this->photo_id,
            words: [...array_values($this->species->name->values), ...array_values($this->breed->name->values ?? []), $this->color, $this->distinctive_marks],
            speciesId: $this->species_id,
            governorateId: $this->governorate_id,
            cityId: $this->city_id,
            verified: $this->is_age_verified,
            breedId: $this->breed_id,
            marks: [$this->status->value, $this->gender?->value, $this->is_neutered ? 'neutered' : null, $this->seeks_mate ? 'seeks_mate' : null],
            at: $this->created_at,
        );
    }

    /** @param Builder<Pet> $query */
    #[Scope]
    protected function managedBy(Builder $query, User $user): void
    {
        // ANY(ARRAY(...)) runs the inner query once, so both sides of the OR can use their index.
        $query->where(fn (Builder $q) => $q
            ->where($this->qualifyColumn('owner_id'), $user->id)
            ->orWhereRaw('pets.organization_id = ANY(ARRAY(
                SELECT organization_id FROM organization_members
                WHERE user_id = ? AND (role = ? OR abilities @> ?::jsonb) AND accepted_at IS NOT NULL AND deleted_at IS NULL))',
                [$user->id, MemberRole::Manager->value, json_encode([WorkAbility::Pets])]));
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Species, $this> */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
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

    /** @return HasOne<QrToken, $this> */
    public function qr(): HasOne
    {
        return $this->hasOne(QrToken::class);
    }

    /** @return HasMany<Ownership, $this> */
    public function ownerships(): HasMany
    {
        return $this->hasMany(Ownership::class)->orderByDesc('started_at');
    }

    /** @return HasMany<Transfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    /**
     * Past owners keep a stake in the pet's history.
     *
     * @return HasMany<Ownership, $this>
     */
    public function pastOwnerships(): HasMany
    {
        return $this->hasMany(Ownership::class)->whereNotNull('ended_at');
    }

    /** @return HasMany<CareStay, $this> */
    public function careStays(): HasMany
    {
        return $this->hasMany(CareStay::class)->orderByDesc('starts_on');
    }
}
