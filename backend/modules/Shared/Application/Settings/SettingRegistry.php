<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Settings;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Every module adds the values it lets the team change. */
final class SettingRegistry
{
    /** @var array<string, SettingGroup> */
    private array $groups = [];

    public function add(SettingGroup ...$groups): void
    {
        foreach ($groups as $group) {
            $this->groups[$group->key] = $group;
        }
    }

    public function get(string $key): SettingGroup
    {
        return $this->groups[$key] ?? throw new NotFoundHttpException;
    }

    /** @return array<string, SettingGroup> */
    public function all(): array
    {
        return $this->groups;
    }
}
