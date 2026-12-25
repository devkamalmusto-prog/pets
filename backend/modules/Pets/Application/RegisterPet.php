<?php

declare(strict_types=1);

namespace Modules\Pets\Application;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Directory\Application\OrganizationAccess;
use Modules\Directory\Domain\WorkAbility;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Shared\Application\SlugGenerator;
use Modules\Taxonomy\Domain\Breed;
use Modules\Taxonomy\Domain\Species;

final class RegisterPet
{
    /** No 0/O, 1/I/L: the code is also read aloud and typed from a tag. */
    private const string ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const int CODE_LENGTH = 8;

    public function __construct(private readonly SlugGenerator $slugs, private readonly OrganizationAccess $organizations) {}

    /** @param array<string, mixed> $fields */
    public function handle(User $owner, array $fields, string $reason = 'registered'): Pet
    {
        if (isset($fields['organization_id'])) {
            $this->organizations->represented($owner, $fields['organization_id'], WorkAbility::Pets);
        }

        return DB::transaction(function () use ($owner, $fields, $reason): Pet {
            $pet = Pet::query()->create([...$fields, 'owner_id' => $owner->id, 'slug' => $this->slug($fields)]);
            $pet->qr()->create(['code' => $this->code(), 'privacy' => QrToken::PRIVACY]);
            $pet->ownerships()->create(['owner_id' => $owner->id, 'reason' => $reason, 'started_at' => now()]);

            return $pet->refresh();
        });
    }

    /** @param array<string, mixed> $fields */
    private function slug(array $fields): string
    {
        $kind = isset($fields['breed_id'])
            ? Breed::query()->whereKey($fields['breed_id'])->firstOrFail()->name
            : Species::query()->whereKey($fields['species_id'])->firstOrFail()->name;

        return $this->slugs->for(Pet::class, $fields['name'], $kind->in((string) config('app.locale')));
    }

    private function code(): string
    {
        do {
            $code = implode('', array_map(
                fn (): string => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)],
                range(1, self::CODE_LENGTH),
            ));
        } while (QrToken::query()->withTrashed()->where('code', $code)->exists());

        return Str::upper($code);
    }
}
