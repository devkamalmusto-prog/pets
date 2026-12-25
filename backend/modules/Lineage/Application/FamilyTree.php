<?php

declare(strict_types=1);

namespace Modules\Lineage\Application;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Lineage\Domain\Mating;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\RequestStatus;

/** Reads several generations with one recursive query, however large the family is. */
final class FamilyTree
{
    public const int GENERATIONS = 4;

    /** Shared ancestors this close make a pairing risky: parents, grandparents and great-grandparents. */
    private const int KIN_GENERATIONS = 3;

    /**
     * Ancestors with their place in the tree: "s" is the father, "sd" the father's mother, and so on.
     *
     * @return array<string, Pet>
     */
    public function ancestors(Pet $pet): array
    {
        $rows = $this->climb([$pet->id], self::GENERATIONS);
        $pets = $this->pets(array_column($rows, 'id'));

        $tree = [];
        foreach ($rows as $row) {
            if ($row->path !== '' && $pets->has($row->id)) {
                $tree[$row->path] = $pets->get($row->id);
            }
        }

        return $tree;
    }

    /** @return Collection<int, Pet> */
    public function siblings(Pet $pet): Collection
    {
        if ($pet->sire_id === null && $pet->dam_id === null) {
            return new Collection;
        }

        return Pet::query()->with(Pet::SUMMARY)->whereKeyNot($pet->id)
            ->where(fn ($q) => $q
                ->when($pet->sire_id, fn ($either, string $id) => $either->orWhere('sire_id', $id))
                ->when($pet->dam_id, fn ($either, string $id) => $either->orWhere('dam_id', $id)))
            ->limit(60)->get();
    }

    /** @return Collection<int, Pet> */
    public function offspring(Pet $pet): Collection
    {
        return Pet::query()->with(Pet::SUMMARY)->whereAny(['sire_id', 'dam_id'], $pet->id)->orderByDesc('birth_date')->limit(60)->get();
    }

    /**
     * The other parents of a pet's children, and everyone it mated with.
     *
     * @param  Collection<int, Pet>  $offspring
     * @return Collection<string, Pet>
     */
    public function mates(Pet $pet, Collection $offspring): Collection
    {
        $ids = $offspring->flatMap(static fn (Pet $child): array => [$child->sire_id, $child->dam_id])->filter()->unique()->reject(static fn (string $id): bool => $id === $pet->id)->values()->all();

        $met = Mating::query()->involving($pet->id)->where('status', RequestStatus::Accepted)
            ->where(static fn ($q) => $q->whereNull('met_on')->orWhere('met_on', '<=', today()))->get(['male_id', 'female_id'])
            ->map(static fn (Mating $mating): string => $mating->male_id === $pet->id ? $mating->female_id : $mating->male_id)->all();
        $all = array_values(array_unique([...array_values($ids), ...$met]));

        return $all === [] ? new Collection : $this->pets($all);
    }

    /**
     * Close ancestors that two pets share, counting the pets themselves.
     *
     * @return Collection<string, Pet>
     */
    public function commonAncestors(Pet $one, Pet $other): Collection
    {
        $ids = static fn (array $rows): array => array_unique(array_column($rows, 'id'));

        return $this->pets(array_values(array_intersect(
            $ids($this->climb([$one->id], self::KIN_GENERATIONS)),
            $ids($this->climb([$other->id], self::KIN_GENERATIONS)),
        )));
    }

    public function isAncestor(string $ancestorId, Pet $of): bool
    {
        return in_array($ancestorId, array_column($this->climb([$of->id], 10), 'id'), true);
    }

    /**
     * @param  list<string>  $roots
     * @return list<object{id: string, path: string}>
     */
    private function climb(array $roots, int $generations): array
    {
        /** @var list<object{id: string, path: string}> */
        return DB::select(<<<'SQL'
            WITH RECURSIVE tree AS (
                SELECT id, sire_id, dam_id, ''::text AS path, 0 AS depth FROM pets WHERE id = ?
                UNION ALL
                SELECT p.id, p.sire_id, p.dam_id, t.path || CASE WHEN p.id = t.sire_id THEN 's' ELSE 'd' END, t.depth + 1
                FROM tree t JOIN pets p ON p.id IN (t.sire_id, t.dam_id)
                WHERE t.depth < ?
            )
            SELECT id, path FROM tree
            SQL, [$roots[0], $generations]);
    }

    /**
     * Deceased and even deleted ancestors keep their place in the tree.
     *
     * @param  list<string>  $ids
     * @return Collection<string, Pet>
     */
    private function pets(array $ids): Collection
    {
        return Pet::query()->withTrashed()->with(Pet::SUMMARY)->whereKey(array_unique($ids))->get()->keyBy('id');
    }
}
