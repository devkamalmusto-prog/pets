<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Modules\Geo\Http\AddressResource;
use Modules\Media\Http\MediaResource;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Pets\Domain\CardAudience;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Application\Caching\CacheArea;
use Modules\Shared\Application\Caching\PlatformCache;

/** Builds the public card. Contact details and health notes appear only as far as the owner and the situation allow. */
final class PetCard
{
    private const array RELATIONS = [...Pet::SUMMARY, 'qr', 'owner.avatar', 'governorate', 'city', 'organization.logo'];

    /** @param iterable<CardSection> $sections */
    public function __construct(private readonly iterable $sections, private readonly PlatformCache $cache) {}

    /** @return array<string, mixed> */
    public function public(string $petId): array
    {
        return $this->cache->remember(
            CacheArea::Cards,
            self::cacheKey($petId, app()->getLocale()),
            function () use ($petId): array {
                $pet = Pet::query()->with(self::RELATIONS)->findOrFail($petId);

                return (array) json_decode((string) json_encode($this->build($pet, $pet->status->audience())), true);
            },
        );
    }

    /** @return array<string, mixed> */
    public function build(Pet $pet, CardAudience $audience): array
    {
        $pet->loadMissing(self::RELATIONS);
        $qr = $pet->qr;
        $trusted = in_array($audience, [CardAudience::Vet, CardAudience::Caretaker], true);
        $lost = $audience === CardAudience::Emergency;
        $showPhone = $trusted || $qr->allows($lost ? 'lost_show_phone' : 'show_phone');
        $phone = $pet->organization->phone ?? $pet->owner->emergency_contact_phone ?? $pet->owner->phone;

        $card = [
            'id' => $pet->id,
            'slug' => $pet->slug,
            'code' => $qr->code,
            'url' => $qr->url(),
            'name' => $pet->name,
            'status' => $pet->status,
            'species' => ['id' => $pet->species->id, 'name' => (string) $pet->species->name, 'icon' => $pet->species->icon],
            'breed' => $pet->breed ? (string) $pet->breed->name : null,
            'gender' => $pet->gender,
            'birth_date' => $pet->birth_date?->toDateString(),
            'is_birth_estimated' => $pet->is_birth_estimated,
            'is_age_verified' => $pet->is_age_verified,
            'color' => $pet->color,
            'coat_type' => $pet->coat_type,
            'is_neutered' => $pet->is_neutered,
            'distinctive_marks' => $pet->distinctive_marks,
            'temperament' => $pet->temperament,
            'photo' => MediaResource::of($pet->photo),
            'is_public' => $pet->is_public,
            'followers_count' => $pet->followers_count,
            'updated_at' => $pet->updated_at,
            'address' => $trusted || $qr->allows('show_area') ? AddressResource::area($pet) : null,
            'owner' => $trusted || $showPhone && $lost || $qr->allows('show_owner') ? $this->owner($pet) : null,
            'phone' => $showPhone ? $phone : null,
            'contacts' => $lost && $showPhone ? $this->contacts($pet) : [],
            'seeks_mate' => $pet->seeks_mate,
            'emergency_instructions' => $lost || $trusted ? $pet->emergency_instructions : null,
            'dietary_notes' => $trusted ? $pet->dietary_notes : null,
        ];

        if ($this->mayShowHealth($qr, $audience)) {
            $card += ['allergies' => $pet->allergies, 'chronic_conditions' => $pet->chronic_conditions];
        }
        foreach ($this->sections as $section) {
            $card[$section->key()] = $section->build($pet, $audience, $this->mayShowHealth($qr, $audience));
        }

        return $card;
    }

    public static function forget(string $petId): void
    {
        /** @var list<string> $locales */
        $locales = config('app.supported_locales');
        foreach ($locales as $locale) {
            app(PlatformCache::class)->forget(CacheArea::Cards, self::cacheKey($petId, $locale));
        }
    }

    private static function cacheKey(string $petId, string $locale): string
    {
        return "{$petId}:{$locale}";
    }

    private function mayShowHealth(QrToken $qr, CardAudience $audience): bool
    {
        return match ($audience) {
            CardAudience::Vet, CardAudience::Caretaker, CardAudience::Adopter => true,
            CardAudience::Emergency => $qr->allows('lost_show_health'),
            CardAudience::Anyone => $qr->allows('show_health'),
        };
    }

    /**
     * Everyone who can be called about a lost pet, whoever finds it.
     *
     * @return list<array{role: string, name: string, phone: string}>
     */
    private function contacts(Pet $pet): array
    {
        $owner = $pet->owner;
        $all = [
            ['role' => 'organization', 'name' => $pet->organization?->name, 'phone' => $pet->organization?->phone],
            ['role' => 'owner', 'name' => $owner->name, 'phone' => $owner->phone],
            ['role' => 'emergency', 'name' => $owner->emergency_contact_name ?? $owner->name, 'phone' => $owner->emergency_contact_phone],
        ];

        return array_values(array_column(array_filter($all, static fn (array $one): bool => $one['name'] !== null && $one['phone'] !== null), null, 'phone'));
    }

    /** @return array<string, mixed> */
    private function owner(Pet $pet): array
    {
        $organization = $pet->organization;

        return $organization
            ? ['type' => 'organization', 'id' => $organization->id, 'name' => $organization->name, 'slug' => $organization->slug, 'avatar' => MediaResource::of($organization->logo)]
            : ['type' => 'person', 'id' => $pet->owner->id, 'name' => $pet->owner->name, 'slug' => $pet->owner->slug, 'avatar' => MediaResource::of($pet->owner->avatar)];
    }
}
