<?php

declare(strict_types=1);

namespace Modules\Identity\Application\References;

use Illuminate\Support\Str;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\Role;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceList;

final class RoleList extends ReferenceList
{
    public function key(): string
    {
        return 'roles';
    }

    public function model(): string
    {
        return Role::class;
    }

    public function ability(): string
    {
        return Permission::ManageRoles->value;
    }

    public function isPublic(): bool
    {
        return false;
    }

    public function fields(): array
    {
        return [
            Field::translated('name')->required(),
            Field::choices('permissions', Permission::values())->required(),
        ];
    }

    public function generated(array $fields): array
    {
        return ['key' => Str::limit(Str::slug($fields['name']['en'], '_'), 30, '').'_'.Str::lower(Str::random(5))];
    }
}
