<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

final class FindProfiles
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Organization>
     */
    public function organizations(array $filters, ?string $term): Builder
    {
        $center = GeoPoint::fromArray($filters);
        $km = (float) ($filters['km'] ?? 50);

        return Organization::query()->approved()
            ->when($term, fn (Builder $q, string $t) => $q->where('name', 'ilike', '%'.addcslashes($t, '%_\\').'%'))
            ->when($filters['kind'] ?? null, fn (Builder $q, mixed $kind) => $q->where('kind', $kind))
            ->when($filters['service_id'] ?? null, fn (Builder $q, string $id) => $q->whereJsonContains('services', $id))
            ->when($filters['emergency'] ?? null, fn (Builder $q) => $q->where('is_emergency', true))
            ->when(($filters['governorate_id'] ?? null) || $center, fn (Builder $q) => $q->whereHas(
                'branches',
                fn (Builder $branch) => $branch->inArea($filters)->when($center, fn (Builder $b, GeoPoint $c) => $b->within($c, $km)),
            ))
            ->when($center, fn (Builder $q, GeoPoint $c) => $q
                ->select('organizations.*')
                ->selectRaw('(SELECT ROUND((MIN(ST_Distance(b.location, ST_GeogFromText(?))) / 1000)::numeric, 1)::float FROM organization_branches b WHERE b.organization_id = organizations.id AND b.deleted_at IS NULL) AS distance_km', [$c->toEwkt()])
                ->orderBy('distance_km'))
            ->orderByDesc('organizations.id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<VetProfile>
     */
    public function vets(array $filters, ?string $term): Builder
    {
        return VetProfile::query()->approved()->inArea($filters)
            ->when($term, fn (Builder $q, string $t) => $q->whereHas('user', fn (Builder $user) => $user->where('name', 'ilike', '%'.addcslashes($t, '%_\\').'%')))
            ->when($filters['specialty_id'] ?? null, fn (Builder $q, string $id) => $q->where('specialty_id', $id))
            ->when(GeoPoint::fromArray($filters), fn (Builder $q, GeoPoint $c) => $q
                ->withDistance($c)->within($c, (float) ($filters['km'] ?? 50))->orderBy('distance_km'))
            ->orderByDesc('vet_profiles.id');
    }
}
