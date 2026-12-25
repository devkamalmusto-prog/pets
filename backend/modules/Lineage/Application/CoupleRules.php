<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Modules\Lineage\Domain\ParentRole;
use Modules\Pets\Domain\Gender;
use Modules\Pets\Domain\Pet;
use Modules\Shared\Domain\BusinessException;

/** What two pets must have to be a couple. Close kin is a warning the owner may accept. */
final class CoupleRules
{
    public function __construct(private readonly FamilyTree $tree) {}

    public function ensure(Pet $one, Pet $other, bool $acceptKinship, string $field): void
    {
        if ($one->id === $other->id) {
            throw BusinessException::because('lineage::errors.same_pet', field: $field);
        }
        if ($one->species_id !== $other->species_id) {
            throw BusinessException::because('lineage::errors.other_species', field: $field);
        }
        if ($one->gender !== null && $one->gender === $other->gender) {
            throw BusinessException::because('lineage::errors.same_gender', field: $field);
        }
        $common = $acceptKinship ? null : $this->tree->commonAncestors($one, $other);
        if ($common?->isNotEmpty()) {
            throw BusinessException::because('lineage::errors.kinship', 409, $field, ['common' => $common->pluck('name')->values()->all()]);
        }
    }

    /** @return array{Pet, Pet}|null the male first, or null when neither gender is known */
    public function inOrder(Pet $one, Pet $other): ?array
    {
        return match (true) {
            $one->gender === Gender::Male, $other->gender === Gender::Female => [$one, $other],
            $one->gender === Gender::Female, $other->gender === Gender::Male => [$other, $one],
            default => null,
        };
    }

    public static function roleOf(Pet $parent, string $field): ParentRole
    {
        return match ($parent->gender) {
            Gender::Male => ParentRole::Sire,
            Gender::Female => ParentRole::Dam,
            null => throw BusinessException::because('lineage::errors.gender_needed', field: $field),
        };
    }
}
