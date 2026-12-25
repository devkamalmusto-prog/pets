<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Directory\Domain\MemberRole;
use Modules\Directory\Domain\Organization;
use Modules\Identity\Domain\User;
use Modules\Shared\Application\SlugGenerator;

final class CreateOrganization
{
    public const array BRANCH_FIELDS = ['governorate_id', 'city_id', 'district', 'address', 'location'];

    public function __construct(private readonly SlugGenerator $slugs) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $user, array $fields): Organization
    {
        return DB::transaction(function () use ($user, $fields): Organization {
            $organization = Organization::query()->create([
                ...Arr::except($fields, self::BRANCH_FIELDS),
                'created_by' => $user->id,
                'slug' => $this->slugs->for(Organization::class, $fields['name']),
            ]);
            $organization->branches()->create([...Arr::only($fields, self::BRANCH_FIELDS), 'phone' => $fields['phone'] ?? null, 'is_main' => true]);
            $organization->members()->create(['user_id' => $user->id, 'role' => MemberRole::Manager, 'accepted_at' => now()]);

            return $organization->refresh();
        });
    }
}
