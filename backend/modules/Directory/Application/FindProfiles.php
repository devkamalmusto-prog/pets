<?php

declare(strict_types=1);

namespace Modules\Directory\Application;

use Illuminate\Database\Eloquent\Builder;
use Modules\Directory\Domain\Branch;
use Modules\Directory\Domain\Organization;
use Modules\Directory\Domain\VetProfile;
use Modules\Search\Application\SearchPlatform;
use Modules\Shared\Domain\ValueObjects\GeoPoint;

/** Lists of places and vets with their filters. Order: as asked, else near first when a point is given, else newest. */
final class FindProfiles
{
    public function __construct(private readonly SearchPlatform $search) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Organization>
     */
    public function organizations(array $filters, ?string $term): Builder
    {
        $center = GeoPoint::fromArray($filters);
        $km = (float) ($filters['km'] ?? 50);

        return Organization::query()->approved()
            ->when($term, fn (Builder $q, string $t) => $q->whereIn('organizations.id', $this->search->idsOf('organization', $t)))
            ->when($filters['kind'] ?? null, fn (Builder $q, mixed $kind) => $q->where('kind', $kind))
            ->when($filters['service_id'] ?? null, fn (Builder $q, string $id) => $q->whereJsonContains('services', $id))
            ->when($filters['emergency'] ?? null, fn (Builder $q) => $q->where('is_emergency', true))
            ->when($filters['open_now'] ?? null, fn (Builder $q) => $q->whereHas('branches', fn (Builder $branch) => $this->openNow($branch)))
            ->tap(fn (Builder $q) => $this->judged($q, $filters))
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
            ->when($term, fn (Builder $q, string $t) => $q->whereIn('vet_profiles.id', $this->search->idsOf('vet', $t)))
            ->when($filters['specialty_id'] ?? null, fn (Builder $q, string $id) => $q->where('specialty_id', $id))
            ->tap(fn (Builder $q) => $this->judged($q, $filters))
            ->when(GeoPoint::fromArray($filters), fn (Builder $q, GeoPoint $c) => $q
                ->withDistance($c)->within($c, (float) ($filters['km'] ?? 50))->orderBy('distance_km'))
            ->orderByDesc('vet_profiles.id');
    }

    /**
     * What places and vets have in common: bookings and stars.
     *
     * @template T of Organization|VetProfile
     *
     * @param  Builder<T>  $query
     * @param  array<string, mixed>  $filters
     */
    private function judged(Builder $query, array $filters): void
    {
        $query->when($filters['bookable'] ?? null, fn (Builder $q) => $q->where('takes_bookings', true))
            ->when($filters['rating'] ?? null, fn (Builder $q, mixed $least) => $q->where('ratings_count', '>', 0)->whereRaw('rating_sum >= ratings_count * ?', [(int) $least]))
            ->when(($filters['sort'] ?? null) === 'rating', fn (Builder $q) => $q->orderByRaw('rating_sum::float / NULLIF(ratings_count, 0) DESC NULLS LAST')->orderByDesc('ratings_count'));
    }

    /** @param Builder<Branch> $branch */
    private function openNow(Builder $branch): void
    {
        $day = strtolower(now()->format('D'));
        $branch->whereRaw("working_hours->?->>'open' <= ? AND working_hours->?->>'close' > ?", [$day, now()->format('H:i'), $day, now()->format('H:i')]);
    }
}
