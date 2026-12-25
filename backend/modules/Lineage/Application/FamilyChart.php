<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Illuminate\Support\Collection;
use Modules\Lineage\Domain\ParentRole;
use Modules\Lineage\Domain\RelativeKind;
use Modules\Lineage\Domain\WrittenRelative;
use Modules\Media\Http\MediaResource;
use Modules\Pets\Domain\Pet;

/**
 * The whole family as one drawing: pets with a card, and relatives their owners wrote down.
 * A pet with a card always takes its place over a written name.
 */
final class FamilyChart
{
    public function __construct(private readonly FamilyTree $tree) {}

    /**
     * @param  bool  $public  drawn for a visitor: pets hidden from the public keep their name only
     * @return array{ancestors: array<string, array<string, mixed>>, siblings: list<array<string, mixed>>, offspring: list<array<string, mixed>>, mates: list<array<string, mixed>>}
     */
    public function draw(Pet $pet, bool $public = false): array
    {
        $ancestors = $this->tree->ancestors($pet);
        $offspring = $this->tree->offspring($pet);
        $written = WrittenRelative::query()->with(['breed', 'photo'])
            ->whereIn('pet_id', [$pet->id, ...array_map(static fn (Pet $ancestor): string => $ancestor->id, $ancestors)])
            ->orderBy('birth_year')->orderBy('id')->get()->all();
        $own = array_filter($written, static fn (WrittenRelative $relative): bool => $relative->pet_id === $pet->id);

        $list = fn (Collection $linked, RelativeKind $kind): array => [
            ...$linked->map(fn (Pet $relative): array => $this->linked($relative, $public))->values()->all(),
            ...array_map(
                fn (WrittenRelative $relative): array => $this->written($relative, mine: true),
                array_values(array_filter($own, static fn (WrittenRelative $relative): bool => $relative->kind === $kind)),
            ),
        ];

        return [
            'ancestors' => $this->ancestors($pet, $ancestors, $written, $public),
            'siblings' => $list($this->tree->siblings($pet), RelativeKind::Sibling),
            'offspring' => $list($offspring, RelativeKind::Child),
            'mates' => $list($this->tree->mates($pet, $offspring), RelativeKind::Mate),
        ];
    }

    /**
     * What an ancestor's own owner wrote continues the tree upwards from that ancestor.
     *
     * @param  array<string, Pet>  $ancestors
     * @param  array<int, WrittenRelative>  $written
     * @return array<string, array<string, mixed>>
     */
    private function ancestors(Pet $pet, array $ancestors, array $written, bool $public): array
    {
        $places = array_map(fn (Pet $ancestor): array => $this->linked($ancestor, $public), $ancestors);
        foreach (['' => $pet, ...$ancestors] as $from => $relative) {
            foreach ($written as $row) {
                $place = $from.$row->place;
                if ($row->pet_id === $relative->id && $row->kind === RelativeKind::Ancestor && strlen($place) <= FamilyTree::GENERATIONS) {
                    $places[$place] ??= $this->written($row, mine: $relative->id === $pet->id);
                }
            }
        }
        uksort($places, static fn (string $a, string $b): int => [strlen($a), $a] <=> [strlen($b), $b]);

        return $places;
    }

    /** @return array<string, mixed> */
    private function linked(Pet $pet, bool $public): array
    {
        $shown = ! $public || $pet->is_public;

        return [
            'id' => $pet->id,
            'written' => false,
            'mine' => false,
            'name' => $pet->name,
            'breed' => $pet->breed ? (string) $pet->breed->name : null,
            'gender' => $pet->gender,
            'birth_year' => $pet->birth_date?->year,
            'photo' => $shown ? MediaResource::of($pet->photo) : null,
            'slug' => $pet->is_public && ! $pet->trashed() ? $pet->slug : null,
            'status' => $pet->status,
            'note' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function written(WrittenRelative $relative, bool $mine): array
    {
        return [
            'id' => $relative->id,
            'written' => true,
            'mine' => $mine,
            'name' => $relative->name,
            'breed' => $relative->breed ? (string) $relative->breed->name : null,
            'gender' => $relative->place === null ? $relative->gender : ParentRole::at($relative->place)->gender(),
            'birth_year' => $relative->birth_year,
            'photo' => MediaResource::of($relative->photo),
            'slug' => null,
            'status' => null,
            'note' => $relative->note,
        ];
    }
}
