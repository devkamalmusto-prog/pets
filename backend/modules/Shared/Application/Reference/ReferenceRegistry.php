<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Reference;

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

    /** @return array<string, ReferenceList> */
    public function all(): array
    {
        return $this->lists;
    }
}
