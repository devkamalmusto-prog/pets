<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identity\Domain\Permission;
use Modules\Identity\Domain\Role;

final class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $owner = [Permission::ManagePets, Permission::WriteCommunity];

        $roles = [
            Role::OWNER => ['مالك حيوان', 'Pet owner', $owner],
            Role::VET => ['طبيب بيطري', 'Veterinarian', [...$owner, Permission::SignMedical]],
            Role::MODERATOR => ['مشرف المجتمع', 'Community moderator', [
                ...$owner, Permission::ViewAdmin, Permission::ModerateCommunity, Permission::MonitorEmergency,
            ]],
            'editor' => ['محرر المحتوى', 'Content editor', [
                ...$owner, Permission::ViewAdmin, Permission::ManageContent, Permission::ManageReference,
            ]],
            Role::ADMIN => ['مدير المنصة', 'Administrator', Permission::cases()],
        ];

        foreach ($roles as $key => [$ar, $en, $permissions]) {
            Role::query()->firstOrCreate(['key' => $key], [
                'name' => compact('ar', 'en'),
                'permissions' => array_column($permissions, 'value'),
            ]);
        }
    }
}
