<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

use Modules\Shared\Domain\Model;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ReferenceRegistry
{
    /** @var array<string, ReferenceList> */
    private array $lists = [];

    public function add(ReferenceList ...$lists): void
    {
        foreach ($lists as $list) {
            $this->lists[$list->key()] = $list;
        }
    }

    public function get(string $key): ReferenceList
    {
        return $this->lists[$key] ?? throw new NotFoundHttpException;
    }

    /**
     * What stands above these rows by its id, such as the species of each vaccine. One query for them all.
     *
     * @param  iterable<Model>  $rows
     * @return array<string, string>
     */
    public function above(ReferenceList $list, iterable $rows): array
    {
        $above = $list->above();
        if ($above === null) {
            return [];
        }
        $parent = $this->get($above);
        $ids = collect($rows)->map(fn (Model $row): mixed => $row->getAttribute((string) $list->parent()))->filter()->unique();

        return $parent->query()->withTrashed()->findMany($ids)
            ->mapWithKeys(fn (Model $row): array => [(string) $row->getKey() => (string) $row->getAttribute($parent->label())])->all();
    }

    /** @return array<string, ReferenceList> */
    public function all(): array
    {
        return $this->lists;
    }
}
