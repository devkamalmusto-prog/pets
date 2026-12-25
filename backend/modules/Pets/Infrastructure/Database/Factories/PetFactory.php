<?php

declare(strict_types=1);

namespace Modules\Pets\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Identity\Domain\User;
use Modules\Pets\Domain\Pet;
use Modules\Pets\Domain\QrToken;
use Modules\Taxonomy\Domain\Species;

/** @extends Factory<Pet> */
final class PetFactory extends Factory
{
    protected $model = Pet::class;

    public function definition(): array
    {
        $name = fake()->firstName();

        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'species_id' => fn () => Species::query()->where('key', 'cat')->sole(['id'])->id,
            'birth_date' => fake()->dateTimeBetween('-6 years', '-1 year')->format('Y-m-d'),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Pet $pet): void {
            $pet->qr()->create(['code' => Str::upper(Str::random(8)), 'privacy' => QrToken::PRIVACY]);
            $pet->ownerships()->create(['owner_id' => $pet->owner_id, 'reason' => 'registered', 'started_at' => now()]);
            $pet->refresh();
        });
    }
}
